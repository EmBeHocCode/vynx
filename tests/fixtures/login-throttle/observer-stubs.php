<?php
function vynx_security_alerts_ready($db):bool { if(!$db->active)throw new RuntimeException('Readiness not transaction protected');return true; }
function vynx_security_alert($db,$user,$type) { if($db->active)throw new RuntimeException('Nested alert');++$GLOBALS['fixtureAlerts'];return true; }
function vynx_security_after_login($db,$user) { if($db->active)throw new RuntimeException('Nested observation');++$GLOBALS['fixtureObservations'];if(!empty($GLOBALS['fixtureObservationError']))throw new RuntimeException('Synthetic observation failure'); }
