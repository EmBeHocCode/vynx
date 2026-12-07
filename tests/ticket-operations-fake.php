<?php
// Stateful SQL contract fake only: never loads DB, bootstrap, configuration, session, HTTP, or provider code.
final class TicketOperationsFake
{
    public bool $active = false;
    public bool $missingSchema = false;
    public string $engine = 'InnoDB';
    public string $charset = 'utf8mb4';
    public ?string $fault = null;
    public bool $zeroAffected = false;
    public int $affected = -1;
    public int $affectedCalls = 0;
    public bool $wrongStateReadback = false;
    public bool $wrongEventReadback = false;
    public bool $ackWithoutWrite = false;
    public array $indexes;
    public int $transactions = 0;
    public int $commits = 0;
    public int $rollbacks = 0;
    public int $mapping = 90;
    public array $trace = [];
    public array $states = [];
    public array $events = [];
    public array $replies = [];
    public array $tickets = [10=>['id'=>10,'user_id'=>1,'channel'=>'console','status'=>'open'],
        11=>['id'=>11,'user_id'=>2,'channel'=>'console','status'=>'answered']];
    public array $users = [1=>['id'=>1,'level'=>'user','banned'=>0],2=>['id'=>2,'level'=>'user','banned'=>0],
        20=>['id'=>20,'level'=>'admin','banned'=>0],21=>['id'=>21,'level'=>'staff','banned'=>0],
        22=>['id'=>22,'level'=>'sp_admin','banned'=>0],23=>['id'=>23,'level'=>'staff','banned'=>1],
        90=>['id'=>90,'level'=>'ai_bot','banned'=>0],91=>['id'=>91,'level'=>'ai_bot','banned'=>0]];

    public function __construct()
    {
        $this->indexes = [];
        $definitions = [
            'vynx_ticket_operations'=>['PRIMARY'=>[0,['ticket_id']],
                'ticket_ops_queue'=>[1,['mode','priority','ticket_id']], 'ticket_ops_assignee'=>[1,['assignee_id','mode','ticket_id']]],
            'vynx_ticket_operation_events'=>['PRIMARY'=>[0,['id']], 'ticket_ops_request'=>[0,['ticket_id','request_hash']],
                'ticket_ops_revision'=>[0,['ticket_id','revision']]],
        ];
        foreach ($definitions as $table=>$named) foreach ($named as $name=>[$nonUnique,$columns]) {
            foreach ($columns as $i=>$column) $this->indexes[] = ['TABLE_NAME'=>$table,'INDEX_NAME'=>$name,
                'NON_UNIQUE'=>(string)$nonUnique,'SEQ_IN_INDEX'=>(string)($i+1),'COLUMN_NAME'=>$column,'SUB_PART'=>null];
        }
    }

    public function transaction(callable $callback)
    {
        if ($this->active) throw new LogicException('Unexpected nested transaction');
        $this->transactions++; $this->active = true;
        $snapshot = [$this->states, $this->events, $this->replies];
        try {
            $result = $callback($this);
            if ($this->fault === 'commit') throw new RuntimeException('Synthetic commit ambiguity');
            $this->commits++;
            return $result;
        } catch (Throwable $error) {
            [$this->states, $this->events, $this->replies] = $snapshot;
            $this->rollbacks++;
            throw $error;
        } finally { $this->active = false; }
    }

    private function sql(string $sql, array $params): string
    {
        $prefix = 'SET STATEMENT max_statement_time=2 FOR ';
        if (!str_starts_with($sql, $prefix)) throw new LogicException('SQL without fixed deadline');
        if (!$this->active && !str_contains($sql, '@@in_transaction')) throw new LogicException('SQL outside transaction');
        if (substr_count($sql, '?') !== count($params)) throw new LogicException('SQL binding mismatch');
        $sql = substr($sql, strlen($prefix));
        $this->trace[] = ['sql'=>$sql,'params'=>$params];
        if ($this->fault !== null && $this->fault !== 'commit' && str_contains($sql, $this->fault)) {
            throw new RuntimeException('Synthetic SQL failure');
        }
        return $sql;
    }

    public function get_list_safe(string $sql, array $params = []): array
    {
        $sql = $this->sql($sql, $params);
        if ($sql === "SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('vynx_ticket_operations','vynx_ticket_operation_events') ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX LIMIT 129") return $this->indexes;
        if (!str_starts_with($sql, 'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES')) throw new LogicException('Unexpected list SQL');
        $names = ['tbl_tickets','tbl_ticket_replies','users','vynx_ticket_operations','vynx_ticket_operation_events'];
        if (str_contains($sql, "'vynx_ai_bot_accounts'")) $names[] = 'vynx_ai_bot_accounts';
        if ($this->missingSchema) array_pop($names);
        return array_map(fn($name)=>['TABLE_NAME'=>$name,'ENGINE'=>$this->engine], $names);
    }

    public function get_row_safe(string $sql, array $params = [])
    {
        $sql = $this->sql($sql, $params);
        if (str_starts_with($sql, 'SELECT @@in_transaction')) return ['in_transaction'=>$this->active ? '1':'0',
            'connection_charset'=>$this->charset,'results_charset'=>$this->charset];
        if ($sql === "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forum_notifications'") {
            return ['ENGINE'=>$this->engine];
        }
        if (!str_ends_with($sql, ' FOR UPDATE')) throw new LogicException('Decision read without current row lock');
        if ($sql === 'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE') return $this->users[$params[0]] ?? false;
        if ($sql === "SELECT user_id FROM vynx_ai_bot_accounts WHERE bot_key='meow-ai' FOR UPDATE") return ['user_id'=>$this->mapping];
        if ($sql === 'SELECT id,user_id,channel,status FROM tbl_tickets WHERE id=? FOR UPDATE') return $this->tickets[$params[0]] ?? false;
        if (str_starts_with($sql, 'SELECT ticket_id,revision,category,priority,mode,assignee_id,object_kind,object_ref,released_after_reply_id,reason_code,observed_status FROM vynx_ticket_operations')) {
            $row = $this->states[$params[0]] ?? false;
            if ($row && $this->wrongStateReadback) $row['revision']++;
            return $row;
        }
        if ($sql === 'SELECT revision,input_hash FROM vynx_ticket_operation_events WHERE ticket_id=? AND request_hash=? FOR UPDATE') {
            $row = $this->events[$params[0].':'.$params[1]] ?? false;
            if ($row && $this->wrongEventReadback) $row['revision']++;
            return $row;
        }
        if (str_starts_with($sql, 'SELECT id FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=1')) {
            $expected = 'SELECT id FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=1'
                .(isset($params[1]) ? ' AND (user_id IS NULL OR user_id<>?)' : '')
                .' ORDER BY id DESC LIMIT 1 FOR UPDATE';
            if ($sql !== $expected) throw new LogicException('Human guard SQL must include orphaned NULL user IDs');
            $rows = array_filter($this->replies, static fn($row)=>$row['ticket_id']===$params[0]
                && $row['is_admin']===1 && (!isset($params[1]) || $row['user_id']!==$params[1]));
            if (!$rows) return false;
            return ['id'=>max(array_column($rows, 'id'))];
        }
        throw new LogicException('Unexpected row SQL: '.$sql);
    }

    public function query_safe(string $sql, array $params = []): bool
    {
        $sql = $this->sql($sql, $params); $this->affected = -1;
        if ($this->zeroAffected) return false;
        if ($this->ackWithoutWrite) return true;
        $fields = ['category','priority','mode','assignee_id','object_kind','object_ref','released_after_reply_id','reason_code','observed_status'];
        if (str_starts_with($sql, 'INSERT INTO vynx_ticket_operations ')) {
            if (isset($this->states[$params[0]])) throw new RuntimeException('Duplicate synthetic state');
            $this->states[$params[0]] = ['ticket_id'=>$params[0],'revision'=>$params[1]] + array_combine($fields, array_slice($params, 2));
        } elseif (str_starts_with($sql, 'UPDATE vynx_ticket_operations SET revision=')) {
            $id = $params[10]; $revision = $params[11];
            if (!isset($this->states[$id]) || $this->states[$id]['revision'] !== $revision) return false;
            $this->states[$id] = ['ticket_id'=>$id,'revision'=>$params[0]] + array_combine($fields, array_slice($params, 1, 9));
        } elseif (str_starts_with($sql, 'INSERT INTO vynx_ticket_operation_events ')) {
            $key = $params[0].':'.$params[5];
            if (isset($this->events[$key])) throw new RuntimeException('Duplicate synthetic event');
            foreach ($this->events as $row) if ($row['ticket_id']===$params[0] && $row['revision']===$params[1]) {
                throw new RuntimeException('Duplicate synthetic revision');
            }
            $this->events[$key] = array_combine(['ticket_id','revision','actor_id','actor_kind','action','request_hash','input_hash','before_state','after_state'], $params);
        } else throw new LogicException('Unexpected write SQL: '.$sql);
        return true;
    }

    public function affected_rows(): int { $this->affectedCalls++; return $this->affected; }
}
