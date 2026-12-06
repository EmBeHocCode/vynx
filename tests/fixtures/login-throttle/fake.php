<?php
declare(strict_types=1);

class LoginFixtureDB
{
    public array $users = [];
    public array $sessions = [];
    public array $tokens = [];
    public array $logs = [];
    public array $trace = [];
    public bool $active = false;
    public bool $schema = true;
    public bool $engine = true;
    public bool $failCommit = false;
    public bool $failUpdate = false;
    public bool $failRemember = false;
    public bool $failLog = false;
    public int $lastId = 0;
    public int $commits = 0;
    public int $rollbacks = 0;
    public int $identityBeforeCommit = 0;
    public bool $allowLegacy = false;
    public $beforeFreshRead = null;
    public $beforeLockedIdentity = null;
    public array $identityLookupArgs = [];

    public function __construct()
    {
        $this->users[11] = ['id'=>11,'username'=>'fixture','password'=>sha1('correct-password'),
            'banned'=>0,'level'=>'user','status_2fa'=>0,'secretkey'=>'fixture-secret','token'=>'fixture-token',
            'login_attempts'=>0,'login_failure_window_started_at'=>null,'login_locked_until'=>null,
            'device'=>'original-device','time_session'=>0,'email'=>'fixture@example.invalid'];
    }

    public function transaction(callable $callback)
    {
        if ($this->active) throw new RuntimeException('Nested fixture transaction');
        $before = [$this->users,$this->sessions,$this->tokens,$this->logs];
        $this->active = true;
        try {
            $result = $callback($this);
            if (count($this->sessions)>count($before[1]) && isset($_SESSION['auth_user_id'])) ++$this->identityBeforeCommit;
            if ($this->failCommit) throw new RuntimeException('Synthetic commit failure');
            ++$this->commits;
            return $result;
        } catch (Throwable $e) {
            [$this->users,$this->sessions,$this->tokens,$this->logs] = $before;
            ++$this->rollbacks;
            throw $e;
        } finally { $this->active = false; }
    }

    public function get_list_safe(string $sql, array $args = []): array
    {
        $this->trace[] = $sql;
        if (!$this->active) throw new RuntimeException('Fixture read outside transaction');
        if (str_contains($sql,'information_schema.COLUMNS')) {
            return $this->schema ? [
                ['COLUMN_NAME'=>'login_attempts','DATA_TYPE'=>'int','IS_NULLABLE'=>'NO'],
                ['COLUMN_NAME'=>'login_failure_window_started_at','DATA_TYPE'=>'datetime','IS_NULLABLE'=>'YES'],
                ['COLUMN_NAME'=>'login_locked_until','DATA_TYPE'=>'datetime','IS_NULLABLE'=>'YES'],
            ] : [];
        }
        if (str_contains($sql,'information_schema.TABLES')) {
            return array_map(fn($name)=>['TABLE_NAME'=>$name,'ENGINE'=>$this->engine?'InnoDB':'MyISAM'],['users','auth_sessions','auth_tokens']);
        }
        throw new RuntimeException('Unexpected fixture list SQL');
    }

    public function get_row_safe(string $sql, array $args = [])
    {
        $this->trace[] = $sql;
        $hint=$sql==='SET STATEMENT max_statement_time=2 FOR SELECT id FROM users WHERE username=? LIMIT 1';
        if (!$this->allowLegacy && (!$this->active || (!$hint&&!str_contains($sql, 'FOR UPDATE')))) throw new RuntimeException('Expected locked fixture read');
        if($hint){foreach($this->users as$u)if(strcasecmp($u['username'],$args[0])===0)return['id'=>$u['id']];return false;}
        if(str_contains($sql,'WHERE id=? AND username=?')){
            $this->identityLookupArgs=$args;
            if($this->beforeLockedIdentity){$f=$this->beforeLockedIdentity;$this->beforeLockedIdentity=null;$f($this);}
            $user=$this->users[$args[0]]??null;
            return $user&&strcasecmp($user['username'],$args[1])===0?$user:false;
        }
        if (preg_match('/WHERE\s+`?username`?\s*=\s*\?/i',$sql)) {
            foreach ($this->users as $u) if ($u['username'] === $args[0]) return $u;
            return false;
        }
        if (str_contains($sql,'WHERE id=?')) {
            if ($this->beforeFreshRead) { $f=$this->beforeFreshRead; $this->beforeFreshRead=null; $f($this); }
            return $this->users[$args[0]] ?? false;
        }
        if (str_contains($sql,'`token` = ?')) {
            foreach ($this->users as $u) if ($u['token'] === $args[0] && !$u['banned']) return $u;
            return false;
        }
        throw new RuntimeException('Unexpected fixture row SQL');
    }

    public function update_safe(string $table, array $fields, string $where, array $args = []): bool
    {
        $this->trace[] = 'UPDATE '.$table.' '.implode(',',array_keys($fields));
        if (!$this->active && !$this->allowLegacy) throw new RuntimeException('Expected transactional update');
        if ($this->failUpdate) return false;
        if ($table === 'users') {
            if (!isset($this->users[$args[0]])) return false;
            if (count($args)>1 && $this->users[$args[0]]['password'] !== $args[1]) return false;
            $changed=false;
            foreach ($fields as $key=>$value) {
                if (!$this->allowLegacy && ($key === 'banned' || ($key === 'device' && $value === 'attack-device'))) throw new RuntimeException('Unexpected lock side effect');
                $changed = $changed || ($this->users[$args[0]][$key] ?? null) !== $value;
                $this->users[$args[0]][$key] = $value;
            }
            return $changed;
        }
        if ($table === 'auth_sessions' && isset($this->sessions[$args[0]])) {
            $this->sessions[$args[0]] = array_merge($this->sessions[$args[0]],$fields);
            return true;
        }
        throw new RuntimeException('Unexpected fixture update');
    }

    public function insert_safe(string $table, array $fields): bool
    {
        if (!$this->active && !$this->allowLegacy) throw new RuntimeException('Expected transactional insert');
        $this->trace[] = 'INSERT '.$table;
        ++$this->lastId;
        if ($table === 'auth_sessions') $this->sessions[$this->lastId]=$fields;
        elseif ($table === 'auth_tokens') { if ($this->failRemember) throw new RuntimeException('Synthetic remember failure'); $this->tokens[$this->lastId]=$fields; }
        elseif ($table === 'logs') { if ($this->failLog) throw new RuntimeException('Synthetic audit failure'); $this->logs[$this->lastId]=$fields; }
        else throw new RuntimeException('Unexpected fixture insert');
        return true;
    }
    public function get_id_insert(): int { return $this->lastId; }
    public function site(string $key) { return $key==='status_captcha' ? ($GLOBALS['fixtureCaptcha']??0) : ''; }
    public function query_safe(string $sql,array $args=[]):bool {
        if ($this->active && (str_starts_with($sql,'UPDATE `auth_tokens` SET `revoked_at`') || str_starts_with($sql,'UPDATE `auth_sessions` SET `revoked_at`'))) {
            $key=str_contains($sql,'`auth_tokens`')?'tokens':'sessions';
            foreach($this->$key as &$row)if($row['user_id']===$args[0])$row['revoked_at']='synthetic';
            return true;
        }
        if (!$this->allowLegacy || !str_contains($sql,'SET `login_attempts` = `login_attempts` + 1')) throw new RuntimeException('Unexpected fixture query');
        ++$this->users[$args[0]]['login_attempts'];return true;
    }
}

function Anti_xss($value) { return trim(addslashes((string)$value)); }
function JsonMsg($status,$message) { return json_encode(['status'=>$status,'msg'=>$message],JSON_UNESCAPED_UNICODE); }
function myip() { return '192.0.2.1'; }
function gettime() { return date('Y/m/d H:i:s'); }
function vynx_login_return_target($value) { return is_string($value)&&$value==='/customer/orders'?$value:null; }
function vynx_login_return_record($value) { return $value; }
function vynx_login_return_from_record($value) { return $value; }
function vynx_profile_login_redirect($user,$value) { return $value??'/home'; }
function curl_get($url) { ++$GLOBALS['fixtureHttpCalls'];return $GLOBALS['fixtureCaptchaBody']??'{"success":false}'; }
