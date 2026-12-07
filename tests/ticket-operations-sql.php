<?php
declare(strict_types=1);

// Loaded only by the hash/marker/socket-guarded synthetic MariaDB acceptance runner.
function tos_check(bool $condition, string $label): void
{
    if (!$condition) { $GLOBALS['tos_failed_check'] = $label; throw new RuntimeException('Synthetic assertion failed'); }
    $GLOBALS['tos_checks'][] = $label;
}

function tos_denied(callable $call, string $label, ?string $class = DomainException::class, ?int $code = null): void
{
    $caught = null;
    try { $call(); } catch (Throwable $error) { $caught = $error; }
    tos_check($caught !== null && ($class === null || $caught instanceof $class)
        && ($code === null || $caught->getCode() === $code), $label);
}

function tos_event_count(mysqli $raw, int $ticket): int
{
    return (int)tos_scalar($raw, 'SELECT COUNT(*) FROM vynx_ticket_operation_events WHERE ticket_id=?', [$ticket]);
}

function tos_verify_owner($connection, array $ticket, array $selection): void
{
    vynx_ticket_ops_verify_object($connection, (int)$ticket['user_id'], $selection['object_kind'], $selection['object_ref']);
}

function ticket_operations_sql_acceptance($db, mysqli $raw, string $root, string $manifestPin): array
{
    $GLOBALS['tos_checks'] = [];
    $cases = [];
    $phase = static function (string $name) use (&$cases): void {
        $GLOBALS['tos_phase'] = $name; $cases[] = $name;
    };
    $state = static fn(int $ticket, int $actor = 1): array => tos_read($db, $actor, $ticket)['ticketOps'];
    $guard = static function (int $ticket, int $revision) use ($db): void {
        $db->transaction(static fn($connection) => tos_worker_guard($connection, $ticket, $revision));
    };

    $phase('read_and_owner_access');
    $initial = $state(101, 9);
    tos_check($initial['revision'] === 0 && $initial['category'] === 'other' && $initial['priority'] === 'normal'
        && $initial['mode'] === 'bot' && $initial['assigneeId'] === null, 'owner_reads_default_state');
    tos_check(tos_event_count($raw, 101) === 0
        && (int)tos_scalar($raw, 'SELECT COUNT(*) FROM vynx_ticket_operations WHERE ticket_id=101') === 0, 'read_does_not_initialize_state_or_event');
    tos_denied(static fn() => tos_read($db, 10, 101), 'foreign_customer_cannot_read');
    tos_denied(static fn() => tos_read($db, 9, 191), 'public_channel_denied');
    tos_denied(static fn() => tos_read($db, 9, 999999), 'missing_ticket_denied');

    $phase('category_cas_and_replay');
    $key = str_repeat('1',32);
    $first = tos_apply($db, 9, 101, 0, 'category', ['category'=>'technical'], $key);
    tos_check($first['status'] === 'ok' && !$first['replayed'] && $first['ticketOps']['revision'] === 1
        && $first['ticketOps']['category'] === 'technical', 'owner_category_commits_one_revision');
    $replay = tos_apply($db, 9, 101, 0, 'category', ['category'=>'technical'], $key);
    tos_check($replay['replayed'] && $replay['receiptRevision'] === 1 && tos_event_count($raw,101) === 1, 'exact_request_replay_no_duplicate_event');
    tos_denied(static fn() => tos_apply($db,9,101,0,'category',['category'=>'billing'],$key), 'same_request_key_different_input_denied');
    tos_denied(static fn() => tos_apply($db,9,101,0,'category',['category'=>'billing']), 'stale_revision_conflict', VynxTicketOperationsConflict::class);
    tos_check(tos_event_count($raw,101) === 1 && $state(101)['revision'] === 1, 'cas_failures_leave_state_events_unchanged');
    tos_denied(static fn() => tos_apply($db,9,101,1,'category',['category'=>'technical','body'=>'SYNTHETIC_BODY_MUST_NOT_ENTER_OPERATION_EVENTS']), 'body_field_rejected_before_persistence');

    $phase('manual_priority_and_rbac');
    $manual = tos_apply($db,1,102,0,'manual_triage',['category'=>'billing','priority'=>'high']);
    tos_check($manual['ticketOps']['category'] === 'billing' && $manual['ticketOps']['priority'] === 'high', 'human_sets_manual_category_priority');
    tos_denied(static fn() => tos_apply($db,9,102,1,'manual_triage',['category'=>'technical','priority'=>'high']), 'customer_cannot_set_manual_priority');
    tos_denied(static fn() => tos_apply($db,9,102,1,'assign',['assignee_id'=>1]), 'customer_cannot_assign');
    tos_denied(static fn() => tos_apply($db,1,102,1,'assign',['assignee_id'=>20]), 'ai_bot_not_human_assignee');
    tos_denied(static fn() => tos_apply($db,1,102,1,'assign',['assignee_id'=>9]), 'member_not_human_assignee');
    tos_check(tos_event_count($raw,102) === 1, 'rbac_denials_no_event');

    $phase('registered_bot_triage');
    $facts = ['category'=>'provisioning','reason'=>'provisioning_review','observed_status'=>'review'];
    $triage = vynx_ticket_operations_worker_triage($db,tos_actor(20),103,0,$facts,str_repeat('2',32),'tos_worker_authorize','tos_config');
    tos_check($triage['ticketOps']['priority'] === 'high' && $triage['ticketOps']['mode'] === 'waiting_human'
        && $triage['ticketOps']['category'] === 'provisioning', 'registered_bot_closed_triage_requests_human');
    tos_check(tos_scalar($raw,'SELECT actor_kind FROM vynx_ticket_operation_events WHERE ticket_id=103') === 'bot', 'triage_event_records_bot_not_admin');
    tos_denied(static fn() => vynx_ticket_operations_worker_triage($db,tos_actor(21),104,0,$facts,str_repeat('3',32),static fn($connection)=>null,'tos_config'), 'unregistered_bot_denied');
    tos_denied(static fn() => vynx_ticket_operations_apply($db,tos_actor(20),104,0,'take',[],str_repeat('d',32),
        'tos_worker_authorize','tos_config'), 'bot_human_route_denied_even_with_valid_server_identity');
    tos_check(tos_worker_read($db,103)['mayModel'] === false, 'waiting_human_blocks_generation');
    tos_check(tos_event_count($raw,104) === 0, 'unregistered_attempt_no_persistence');

    $phase('assign_take_release_and_waiting_human');
    $assigned = tos_apply($db,1,105,0,'assign',['assignee_id'=>2]);
    tos_check($assigned['ticketOps']['assigneeId'] === 2 && $assigned['ticketOps']['mode'] === 'human', 'admin_assigns_eligible_staff');
    tos_denied(static fn() => tos_apply($db,1,105,1,'take'), 'different_human_take_does_not_steal_assignment');
    $taken = tos_apply($db,2,105,1,'take');
    tos_check($taken['ticketOps']['assigneeId'] === 2 && $taken['ticketOps']['revision'] === 2, 'assigned_staff_take_valid');
    tos_denied(static fn() => tos_apply($db,9,105,2,'return_bot'), 'owner_cannot_override_human_takeover');
    tos_exec($raw,"INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(105,2,1,'SYNTHETIC_HUMAN_REPLY_NOT_IN_OPS')")->close();
    $humanReply = (int)$raw->insert_id;
    $released = tos_apply($db,2,105,2,'release',['mode'=>'bot']);
    tos_check($released['ticketOps']['mode'] === 'bot' && $released['ticketOps']['assigneeId'] === null
        && $released['ticketOps']['releasedAfterReplyId'] === $humanReply, 'release_records_staff_reply_watermark');
    tos_check(tos_worker_read($db,105)['mayModel'], 'release_allows_bot_after_acknowledged_human_reply');
    $waiting = tos_apply($db,9,105,3,'request_human');
    tos_check($waiting['ticketOps']['mode'] === 'waiting_human' && !tos_worker_read($db,105)['mayModel'], 'customer_requests_human');
    $back = tos_apply($db,9,105,4,'return_bot');
    tos_check($back['ticketOps']['mode'] === 'bot' && tos_worker_read($db,105)['mayModel'], 'owner_returns_unassigned_waiting_ticket_to_bot');
    tos_exec($raw,"INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(105,2,1,'SYNTHETIC_LATE_HUMAN_REPLY')")->close();
    tos_check(!tos_worker_read($db,105)['mayModel'], 'new_staff_reply_after_release_blocks_bot');

    $phase('null_human_reply_release_watermark');
    tos_exec($raw,"INSERT INTO tbl_tickets(id,user_id,channel,status) VALUES(160,9,'console','open')")->close();
    tos_exec($raw,"INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(160,NULL,1,'SYNTHETIC_ORPHAN_HUMAN_BEFORE_RELEASE')")->close();
    $firstNullHuman = (int)$raw->insert_id;
    $nullBlocked = tos_worker_read($db,160);
    tos_check($nullBlocked['status'] === 'needs_human' && !$nullBlocked['mayModel']
        && $nullBlocked['lastHumanReplyId'] === $firstNullHuman, 'actual_NULL_human_reply_blocks_worker');
    $nullReleased = tos_apply($db,1,160,0,'release',['mode'=>'bot']);
    tos_check($nullReleased['ticketOps']['mode'] === 'bot'
        && $nullReleased['ticketOps']['releasedAfterReplyId'] === $firstNullHuman, 'explicit_release_covers_prior_NULL_human_watermark');
    tos_check(tos_worker_read($db,160)['mayModel'], 'worker_allowed_after_explicit_NULL_human_release');
    tos_exec($raw,"INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(160,NULL,1,'SYNTHETIC_ORPHAN_HUMAN_AFTER_RELEASE')")->close();
    $laterNullHuman = (int)$raw->insert_id;
    $nullBlockedAgain = tos_worker_read($db,160);
    tos_check($laterNullHuman > $firstNullHuman && !$nullBlockedAgain['mayModel']
        && $nullBlockedAgain['lastHumanReplyId'] === $laterNullHuman, 'later_NULL_human_reply_blocks_after_release');
    tos_denied(static fn() => $guard(160,1), 'late_worker_guard_denies_later_NULL_human');
    tos_check($state(160)['revision'] === 1 && tos_event_count($raw,160) === 1,
        'NULL_human_reads_and_guard_do_not_mutate_operation_state');

    $phase('owned_object_callback_and_rollback');
    $ownObject = ['object_kind'=>'order','object_ref'=>str_repeat('a',32)];
    $linked = tos_apply($db,9,106,0,'link_object',$ownObject,null,'tos_verify_owner');
    tos_check($linked['ticketOps']['objectKind'] === 'order' && $linked['ticketOps']['objectRef'] === str_repeat('a',32), 'owner_filtered_order_link_commits');
    tos_denied(static fn() => tos_apply($db,9,106,1,'link_object',['object_kind'=>'order','object_ref'=>str_repeat('b',32)],null,'tos_verify_owner'), 'foreign_order_callback_denied', DomainException::class, 404);
    tos_denied(static fn() => tos_apply($db,9,106,1,'link_object',['object_kind'=>'vps','object_ref'=>'43'],null,'tos_verify_owner'), 'foreign_service_callback_denied', DomainException::class, 404);
    tos_denied(static fn() => tos_apply($db,9,106,1,'link_object',$ownObject), 'object_link_requires_server_verifier');
    $calls = 0;
    $lateObject = static function ($connection,array $ticket,array $selection) use (&$calls): void {
        tos_verify_owner($connection,$ticket,$selection);
        if (++$calls === 2) throw new DomainException('Synthetic ownership changed before commit');
    };
    tos_denied(static fn() => tos_apply($db,9,107,0,'link_object',$ownObject,null,$lateObject), 'post_write_object_revalidation_failure_rollback');
    tos_check($calls === 2 && tos_event_count($raw,107) === 0
        && (int)tos_scalar($raw,'SELECT COUNT(*) FROM vynx_ticket_operations WHERE ticket_id=107') === 0, 'late_object_failure_rolls_back_state_and_event');
    foreach (['vps','hosting'] as $kind) {
        $ticket = $kind === 'vps' ? 108 : 109;
        $linkedService = tos_apply($db,9,$ticket,0,'link_object',['object_kind'=>$kind,'object_ref'=>'42'],null,'tos_verify_owner');
        tos_check($linkedService['ticketOps']['objectKind'] === $kind, 'owned_'.$kind.'_link_valid');
    }

    $phase('role_ban_session_and_config_revocation');
    tos_exec($raw,'UPDATE users SET banned=1 WHERE id=1')->close();
    try { tos_denied(static fn() => tos_apply($db,1,110,0,'take'), 'fresh_banned_admin_denied'); }
    finally { tos_exec($raw,'UPDATE users SET banned=0 WHERE id=1')->close(); }
    tos_exec($raw,"UPDATE users SET level='member' WHERE id=2")->close();
    try { tos_denied(static fn() => tos_apply($db,2,110,0,'take'), 'fresh_demoted_staff_denied'); }
    finally { tos_exec($raw,"UPDATE users SET level='staff' WHERE id=2")->close(); }
    tos_exec($raw,'UPDATE auth_sessions SET revoked_at=NOW() WHERE id=9')->close();
    try { tos_denied(static fn() => tos_apply($db,9,110,0,'category',['category'=>'account']), 'real_revoked_session_denied', DomainException::class, 403); }
    finally { tos_exec($raw,'UPDATE auth_sessions SET revoked_at=NULL WHERE id=9')->close(); }
    tos_exec($raw,'UPDATE auth_sessions SET idle_expires_at=? WHERE id=9',[date('Y-m-d H:i:s',time()-1)])->close();
    try { tos_denied(static fn() => tos_read($db,9,110), 'real_idle_session_expiry_denied', DomainException::class, 403); }
    finally { tos_exec($raw,'UPDATE auth_sessions SET idle_expires_at=? WHERE id=9',[date('Y-m-d H:i:s',time()+1800)])->close(); }
    $reloadCalls = 0;
    $changedConfig = static function () use (&$reloadCalls): array {
        return ['enabled'=>true,'revision'=>++$reloadCalls >= 3 ? 2 : 1];
    };
    tos_denied(static fn() => vynx_ticket_operations_apply($db,tos_actor(1),110,0,'take',[],str_repeat('4',32),tos_authorize(1),$changedConfig), 'config_drift_after_write_rolls_back');
    tos_check(tos_event_count($raw,110) === 0 && $state(110)['revision'] === 0, 'revocation_and_config_failures_leave_no_receipt');

    $phase('actual_http_handle_with_real_session_rows');
    $httpRead = tos_http($db,9,120);
    tos_check($httpRead['status'] === 'success' && $httpRead['ticketOps']['revision'] === 0
        && count($httpRead['objects']) === 3 && $httpRead['assignees'] === [], 'actual_handle_owner_state_and_owned_object_list');
    $serializedObjects = json_encode($httpRead['objects'],JSON_THROW_ON_ERROR);
    tos_check(!str_contains($serializedObjects,str_repeat('b',32)) && !str_contains($serializedObjects,'#43'), 'actual_handle_no_foreign_object_leak');
    $httpCategory = tos_http($db,9,120,'select_category',['category'=>'technical']);
    tos_check($httpCategory['status'] === 'success' && $httpCategory['ticketOps']['category'] === 'technical', 'actual_handle_category_route');
    $httpPriority = tos_http($db,1,120,'triage',['category'=>'billing','priority'=>'high'],1);
    tos_check($httpPriority['ticketOps']['priority'] === 'high' && count($httpPriority['assignees']) === 2, 'actual_handle_manual_priority_and_human_assignees');
    tos_denied(static fn() => tos_http($db,9,120,'triage',['category'=>'technical','priority'=>'high'],2), 'actual_handle_member_privilege_denied',DomainException::class,403);
    tos_denied(static fn() => tos_http($db,10,120), 'actual_handle_foreign_ticket_denied',DomainException::class,404);
    tos_denied(static fn() => tos_http($db,9,120,'select_object',['object_kind'=>'order','object_ref'=>str_repeat('b',32)],2), 'actual_handle_foreign_order_denied',DomainException::class,404);
    $httpLink = tos_http($db,9,120,'select_object',['object_kind'=>'order','object_ref'=>str_repeat('a',32)],2);
    tos_check($httpLink['status'] === 'success' && $httpLink['ticketOps']['objectRef'] === str_repeat('a',32), 'actual_handle_owned_reference_commits');
    $humanRequest = ['action'=>'ops_update','csrf_token'=>'synthetic','ticket_id'=>'120',
        'operation'=>'request_human','revision'=>'3','request_id'=>str_repeat('6',32)];
    $handoff = vynx_ticket_ops_handle($db,$root,tos_actor(9),'ops_update',$humanRequest,false,tos_binding(9),'tos_config');
    tos_check($handoff['ticketOps']['mode'] === 'waiting_human' && !array_key_exists('humanNotificationCount',$handoff)
        && (int)tos_scalar($raw,"SELECT COUNT(*) FROM forum_notifications WHERE related_type='ticket' AND related_id=120 AND user_id IN(1,2)") === 2,
        'actual_handle_handoff_hides_staff_count_and_privately_verifies_two_bells');
    $handoffReplay = vynx_ticket_ops_handle($db,$root,tos_actor(9),'ops_update',$humanRequest,false,tos_binding(9),'tos_config');
    tos_check($handoffReplay['replayed'] && (int)tos_scalar($raw,'SELECT COUNT(*) FROM forum_notifications WHERE related_id=120') === 2,
        'actual_handle_handoff_replay_no_duplicate_bells');
    tos_exec($raw,'ALTER TABLE forum_notifications ENGINE=MyISAM')->close();
    try { tos_denied(static fn() => tos_http($db,9,121,'request_human'), 'actual_handle_nontransactional_notifications_denied'); }
    finally { tos_exec($raw,'ALTER TABLE forum_notifications ENGINE=InnoDB')->close(); }
    tos_check(tos_event_count($raw,121) === 0 && $state(121)['revision'] === 0
        && (int)tos_scalar($raw,'SELECT COUNT(*) FROM forum_notifications WHERE related_id=121') === 0,
        'failed_handoff_rolls_back_state_event_and_notifications');
    $base = ['action'=>'ops_state','csrf_token'=>'synthetic','ticket_id'=>'120'];
    foreach ([$base+['body'=>'synthetic'],array_replace($base,['ticket_id'=>'0120']),array_replace($base,['ticket_id'=>['120']])] as $invalid) {
        tos_denied(static fn() => vynx_ticket_ops_handle($db,$root,tos_actor(9),'ops_state',$invalid,false,tos_binding(9),'tos_config'), 'actual_handle_invalid_state_fields_400_'.count($GLOBALS['tos_checks']),DomainException::class,400);
    }
    $update = ['action'=>'ops_update','csrf_token'=>'synthetic','ticket_id'=>'120','operation'=>'select_category',
        'revision'=>'3','request_id'=>str_repeat('5',32),'category'=>'other'];
    foreach ([array_replace($update,['request_id'=>'short']),array_replace($update,['revision'=>'-1']),$update+['body'=>'SYNTHETIC_BODY_MUST_NOT_ENTER_OPERATION_EVENTS']] as $invalid) {
        tos_denied(static fn() => vynx_ticket_ops_handle($db,$root,tos_actor(9),'ops_update',$invalid,false,tos_binding(9),'tos_config'), 'actual_handle_invalid_update_fields_400_'.count($GLOBALS['tos_checks']),DomainException::class,400);
    }
    tos_denied(static fn() => vynx_ticket_ops_handle($db,$root,tos_actor(9),'ops_state',$base,false,tos_binding(10),'tos_config'), 'synthetic_binding_owner_mismatch_denied',DomainException::class,403);
    $wrongDigest = array_replace(tos_binding(9),['digest'=>str_repeat('0',64)]);
    tos_denied(static fn() => vynx_ticket_ops_handle($db,$root,tos_actor(9),'ops_state',$base,false,$wrongDigest,'tos_config'), 'real_session_digest_mismatch_denied',DomainException::class,403);
    tos_exec($raw,'UPDATE auth_sessions SET revoked_at=NOW() WHERE id=9')->close();
    try { tos_denied(static fn() => tos_http($db,9,120), 'actual_handle_revoked_session_denied',DomainException::class,403); }
    finally { tos_exec($raw,'UPDATE auth_sessions SET revoked_at=NULL WHERE id=9')->close(); }

    $phase('transactional_engine_fail_closed');
    tos_exec($raw,'ALTER TABLE vynx_ticket_operations ENGINE=MyISAM')->close();
    try { tos_denied(static fn() => tos_apply($db,1,111,0,'take'), 'nontransactional_state_engine_denied'); }
    finally { tos_exec($raw,'ALTER TABLE vynx_ticket_operations ENGINE=InnoDB')->close(); }
    tos_check(tos_event_count($raw,111) === 0 && $state(111)['revision'] === 0, 'engine_failure_no_business_write');

    $phase('two_connection_takeover_and_late_worker_guard');
    $preparedView = tos_worker_read($db,130);
    tos_check($preparedView['mayModel'] && $preparedView['ticketOps']['revision'] === 0, 'worker_observation_before_takeover');
    $wait = tos_wait_child($db,$raw,$root,$manifestPin);
    tos_denied(static fn() => $guard(130,0), 'late_worker_guard_denies_after_concurrent_human_takeover');
    tos_check($state(130)['mode'] === 'human' && $state(130)['assigneeId'] === 2
        && tos_event_count($raw,130) === 1, 'concurrent_takeover_single_receipt');
    tos_check((int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=130') === 0, 'late_worker_denial_did_not_insert_reply');

    $phase('final_worker_guard_rollback');
    $beforeReplies = (int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=131');
    tos_denied(static function () use ($db): void {
        $db->transaction(static function ($connection): void {
            tos_worker_guard($connection,131,0);
            $connection->query_safe("INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(131,20,1,'SYNTHETIC_MUST_ROLL_BACK')");
            $connection->query_safe("UPDATE tbl_tickets SET status='closed' WHERE id=131");
            tos_worker_guard($connection,131,0);
        });
    }, 'final_guard_failure_rolls_back_reply');
    tos_check((int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=131') === $beforeReplies
        && tos_scalar($raw,'SELECT status FROM tbl_tickets WHERE id=131') === 'open', 'reply_and_ticket_mutation_rollback_atomically');
    tos_apply($db,9,140,0,'category',['category'=>'technical']);
    tos_denied(static fn() => $guard(140,0), 'late_worker_guard_revision_cas_denied',VynxTicketOperationsConflict::class);
    tos_exec($raw,'UPDATE users SET banned=1 WHERE id=20')->close();
    try { tos_denied(static fn() => $guard(141,0), 'fresh_bot_ban_denies_late_worker'); }
    finally { tos_exec($raw,'UPDATE users SET banned=0 WHERE id=20')->close(); }

    $phase('worker_commit_locked_atomic_reply_state_event');
    $normalFacts = ['category'=>'technical','reason'=>'technical_incident','observed_status'=>'unknown'];
    $commitKey = str_repeat('7',32);
    $db->transaction(static function ($connection) use ($normalFacts,$commitKey): void {
        tos_worker_guard($connection,150,0);
        $connection->query_safe("INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(150,20,1,'SYNTHETIC_WORKER_BODY_NOT_IN_OPS')");
        vynx_ticket_operations_worker_commit_locked($connection,tos_actor(20),150,0,$normalFacts,false,$commitKey,'tos_worker_authorize','tos_config');
    });
    tos_check($state(150)['mode'] === 'bot' && $state(150)['revision'] === 1
        && tos_event_count($raw,150) === 1 && (int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=150') === 1,
        'actual_worker_commit_reply_and_state_event_commit_together');
    tos_check(tos_scalar($raw,'SELECT action FROM vynx_ticket_operation_events WHERE ticket_id=150') === 'worker_commit', 'worker_commit_audit_action_verified');
    tos_denied(static function () use ($db,$normalFacts,$commitKey): void {
        $db->transaction(static function ($connection) use ($normalFacts,$commitKey): void {
            $connection->query_safe("INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(150,20,1,'SYNTHETIC_REPLAY_MUST_ROLL_BACK')");
            vynx_ticket_operations_worker_commit_locked($connection,tos_actor(20),150,0,$normalFacts,false,$commitKey,'tos_worker_authorize','tos_config');
        });
    }, 'worker_commit_replay_cannot_duplicate_parent_reply');
    tos_check(tos_event_count($raw,150) === 1 && (int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=150') === 1,
        'worker_commit_replay_parent_transaction_rolled_back');
    $db->transaction(static function ($connection) use ($normalFacts): void {
        vynx_ticket_operations_worker_commit_locked($connection,tos_actor(20),151,0,$normalFacts,true,str_repeat('8',32),'tos_worker_authorize','tos_config');
    });
    tos_check($state(151)['mode'] === 'waiting_human' && !tos_worker_read($db,151)['mayModel'], 'worker_commit_requires_human_blocks_future_model');
    tos_apply($db,1,152,0,'manual_triage',['category'=>'technical','priority'=>'high']);
    $db->transaction(static function ($connection) use ($normalFacts): void {
        vynx_ticket_operations_worker_commit_locked($connection,tos_actor(20),152,1,$normalFacts,false,str_repeat('9',32),'tos_worker_authorize','tos_config');
    });
    tos_check($state(152)['priority'] === 'high', 'worker_commit_preserves_manual_high_priority');
    tos_denied(static function () use ($db,$normalFacts): void {
        $db->transaction(static function ($connection) use ($normalFacts): void {
            $connection->query_safe("INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(153,20,1,'SYNTHETIC_LATE_OUTER_FAULT')");
            vynx_ticket_operations_worker_commit_locked($connection,tos_actor(20),153,0,$normalFacts,false,str_repeat('a',32),'tos_worker_authorize','tos_config');
            throw new RuntimeException('Synthetic failure after persistence');
        });
    }, 'post_worker_commit_outer_failure_rolls_back',RuntimeException::class);
    tos_check($state(153)['revision'] === 0 && tos_event_count($raw,153) === 0
        && (int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=153') === 0,
        'outer_failure_removes_reply_state_and_event');
    tos_denied(static function () use ($db,$normalFacts): void {
        $db->transaction(static function ($connection) use ($normalFacts): void {
            vynx_ticket_operations_worker_commit_locked($connection,tos_actor(20),153,0,$normalFacts,'false',str_repeat('b',32),'tos_worker_authorize','tos_config');
        });
    }, 'worker_commit_nonboolean_handoff_denied');

    $phase('native_human_reply_locked_in_same_transaction');
    $db->transaction(static function ($connection): void {
        vynx_ticket_operations_human_locked($connection,tos_actor(1),154,tos_authorize(1),'tos_config');
        $connection->query_safe("INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(154,1,1,'SYNTHETIC_MANUAL_REPLY')");
    });
    tos_check($state(154)['mode'] === 'human' && $state(154)['assigneeId'] === 1 && !tos_worker_read($db,154)['mayModel'],
        'actual_human_reply_hook_marks_takeover');
    tos_denied(static function () use ($db): void {
        $db->transaction(static function ($connection): void {
            vynx_ticket_operations_human_locked($connection,tos_actor(1),155,tos_authorize(1),'tos_config');
            $connection->query_safe("INSERT INTO tbl_ticket_replies(ticket_id,user_id,is_admin,message) VALUES(155,1,1,'SYNTHETIC_MANUAL_ROLLBACK')");
            throw new RuntimeException('Synthetic manual persistence failure');
        });
    }, 'manual_reply_hook_outer_failure',RuntimeException::class);
    tos_check($state(155)['revision'] === 0 && tos_event_count($raw,155) === 0
        && (int)tos_scalar($raw,'SELECT COUNT(*) FROM tbl_ticket_replies WHERE ticket_id=155') === 0,
        'manual_reply_hook_and_body_rollback_together');

    $phase('append_only_receipts_and_data_minimization');
    $events = tos_exec($raw,'SELECT before_state,after_state,request_hash,input_hash FROM vynx_ticket_operation_events ORDER BY id')->get_result()->fetch_all(MYSQLI_ASSOC);
    $closedKeys = ['ticket_id','revision','category','priority','mode','assignee_id','object_kind','object_ref',
        'released_after_reply_id','reason_code','observed_status']; sort($closedKeys);
    foreach ($events as $event) {
        foreach (['before_state','after_state'] as $field) {
            $decoded = json_decode($event[$field],true,32,JSON_THROW_ON_ERROR); $keys = array_keys($decoded); sort($keys);
            tos_check($keys === $closedKeys && !str_contains($event[$field],'SYNTHETIC_'), 'event_closed_state_no_body_'.count($GLOBALS['tos_checks']));
        }
        tos_check(preg_match('/^[a-f0-9]{64}$/D',$event['request_hash']) === 1
            && preg_match('/^[a-f0-9]{64}$/D',$event['input_hash']) === 1, 'event_opaque_hashes_'.count($GLOBALS['tos_checks']));
    }
    tos_check((int)tos_scalar($raw,"SELECT COUNT(*) FROM vynx_ticket_operation_events WHERE before_state LIKE '%SYNTHETIC_BODY%' OR after_state LIKE '%SYNTHETIC_BODY%'") === 0, 'ticket_transcript_not_copied_to_state_events');
    tos_check(tos_scalar($raw,'SELECT status FROM tbl_tickets WHERE id=101') === 'open'
        && tos_scalar($raw,'SELECT status FROM tbl_tickets WHERE id=120') === 'open', 'operations_do_not_close_tickets');
    return ['checks'=>count($GLOBALS['tos_checks']),'checkNames'=>$GLOBALS['tos_checks'],'businessCases'=>count($cases),
        'caseNames'=>$cases,'concurrency'=>$wait,'httpHandleTested'=>true,'actualNetworkHttpTested'=>false];
}
