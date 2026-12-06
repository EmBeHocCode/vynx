<?php
// One server-owned approval per authenticated room. This is not a DB commit receipt.
final class VynxTicketReplyApproval
{
    public function __construct(private string $directory)
    {
        $resolved = realpath($directory);
        if ($resolved === false || !is_dir($resolved) || is_link($directory)) {
            throw new RuntimeException('Approval storage unavailable');
        }
        for ($path = $resolved; dirname($path) !== $path; $path = dirname($path)) {
            if (is_link($path)) throw new RuntimeException('Linked approval storage rejected');
        }
        $this->directory = $resolved;
    }

    private function scope(array $binding): string
    {
        $keys = array_keys($binding); sort($keys);
        if ($keys !== ['authSessionId', 'owner', 'room', 'sessionDigest']
            || !is_int($binding['owner']) || $binding['owner'] < 1
            || !is_int($binding['authSessionId']) || $binding['authSessionId'] < 1
            || !is_string($binding['room']) || !preg_match('/^[a-f0-9]{32}$/D', $binding['room'])
            || !is_string($binding['sessionDigest']) || !preg_match('/^[a-f0-9]{64}$/D', $binding['sessionDigest'])) {
            throw new DomainException('Invalid trusted approval binding');
        }
        return hash('sha256', implode(':', [$binding['owner'], $binding['authSessionId'], $binding['sessionDigest'], $binding['room']]));
    }

    private function token(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) throw new DomainException('Invalid approval token');
        return hash('sha256', $token);
    }

    private function store(array $binding, callable $operation, bool $create = false)
    {
        $scope = $this->scope($binding);
        $path = $this->directory . DIRECTORY_SEPARATOR . $scope . '.json';
        if (is_link($path) || (file_exists($path) && !is_file($path))) throw new RuntimeException('Invalid approval storage');
        $new = !file_exists($path);
        if ($new && !$create) throw new DomainException('Approval not found');
        $handle = @fopen($path, $new ? 'x+b' : 'r+b');
        if ($handle === false && $new && is_file($path) && !is_link($path)) {
            $new = false; $handle = @fopen($path, 'r+b');
        }
        if ($handle === false) throw new RuntimeException('Approval storage unavailable');
        try {
            if (!flock($handle, LOCK_EX)) throw new RuntimeException('Approval lock unavailable');
            $stat = fstat($handle);
            if (!$stat || $stat['size'] > 16384 || ($stat['nlink'] ?? 1) > 1) throw new RuntimeException('Invalid approval record');
            rewind($handle); $raw = stream_get_contents($handle, 16385);
            if ($raw === false) throw new RuntimeException('Cannot read approval record');
            if ($raw === '') {
                if (!$new) throw new RuntimeException('Incomplete approval record; manual review required');
                $record = null;
            } else {
                $record = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($record) || ($record['schema'] ?? null) !== 1 || ($record['scope'] ?? '') !== $scope
                    || !in_array($record['state'] ?? '', ['READY', 'CLAIMED', 'DONE', 'UNKNOWN', 'CANCELLED', 'EXPIRED'], true)
                    || !is_string($record['tokenHash'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $record['tokenHash'])
                    || !is_int($record['ticketId'] ?? null) || $record['ticketId'] < 1
                    || !is_string($record['contentHash'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $record['contentHash'])
                    || !is_string($record['snapshot'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $record['snapshot'])
                    || !is_int($record['issuedAt'] ?? null) || $record['issuedAt'] < 0
                    || !is_int($record['expiresAt'] ?? null) || $record['expiresAt'] - $record['issuedAt'] !== 300) {
                    throw new RuntimeException('Invalid approval record');
                }
                if (in_array($record['state'], ['READY', 'CLAIMED'], true)
                    && (!is_string($record['body'] ?? null) || !hash_equals($record['contentHash'], hash('sha256', $record['body'])))) {
                    throw new RuntimeException('Approval content mismatch');
                }
                if ($record['state'] === 'DONE' && (!is_array($record['receipt'] ?? null)
                    || array_diff(array_keys($record['receipt']), ['replyId','ticketId'])
                    || count($record['receipt']) !== 2 || !is_int($record['receipt']['replyId'] ?? null)
                    || $record['receipt']['replyId'] < 1 || ($record['receipt']['ticketId'] ?? null) !== $record['ticketId'])) {
                    throw new RuntimeException('Invalid saved receipt');
                }
            }
            $before = $record;
            $result = $operation($record, $scope);
            if ($record !== $before || $new) {
                $bytes = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                if (strlen($bytes) > 16384) throw new RuntimeException('Approval record too large');
                rewind($handle);
                if (!ftruncate($handle, 0) || fwrite($handle, $bytes) !== strlen($bytes) || !fflush($handle)
                    || !function_exists('fsync') || !fsync($handle)) throw new RuntimeException('Cannot durably save approval');
            }
            return $result;
        } finally {
            flock($handle, LOCK_UN); fclose($handle);
        }
    }

    public function issue(array $binding, int $ticketId, string $snapshot, string $body, int $now): array
    {
        if ($ticketId < 1 || !preg_match('/^[a-f0-9]{64}$/D', $snapshot) || $now < 0 || $now > PHP_INT_MAX - 300
            || strlen($body) > 8000
            || !preg_match('//u', $body) || trim($body) !== $body || $body === ''
            || mb_strlen($body, 'UTF-8') > 2000 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $body)) {
            throw new DomainException('Invalid approved reply');
        }
        return $this->store($binding, static function (&$record, $scope) use ($ticketId, $snapshot, $body, $now): array {
            if (is_array($record) && in_array($record['state'], ['CLAIMED', 'UNKNOWN'], true)) {
                throw new DomainException('Previous send requires manual ticket verification');
            }
            $token = bin2hex(random_bytes(32));
            $record = ['schema'=>1, 'scope'=>$scope, 'state'=>'READY', 'tokenHash'=>hash('sha256', $token),
                'ticketId'=>$ticketId, 'snapshot'=>$snapshot, 'body'=>$body, 'contentHash'=>hash('sha256', $body),
                'issuedAt'=>$now, 'expiresAt'=>$now + 300];
            return ['token'=>$token, 'ticketId'=>$ticketId, 'body'=>$body, 'expiresAt'=>$record['expiresAt']];
        }, true);
    }

    public function claim(array $binding, string $token, int $now): array
    {
        $pin = $this->token($token);
        return $this->store($binding, static function (&$record) use ($pin, $now): array {
            if (!is_array($record) || !hash_equals($record['tokenHash'], $pin)) throw new DomainException('Approval not found');
            if ($record['state'] === 'DONE') return ['state'=>'DONE', 'receipt'=>$record['receipt']];
            if ($record['state'] !== 'READY') return ['state'=>$record['state']];
            if ($record['expiresAt'] <= $now || $now < $record['issuedAt']) {
                $record['state'] = 'EXPIRED'; unset($record['body']); return ['state'=>'EXPIRED'];
            }
            $record['state'] = 'CLAIMED'; $record['claimedAt'] = $now;
            return ['state'=>'CLAIMED', 'ticketId'=>$record['ticketId'], 'snapshot'=>$record['snapshot'],
                'body'=>$record['body'], 'contentHash'=>$record['contentHash']];
        });
    }

    public function finish(array $binding, string $token, array $receipt): array
    {
        $pin = $this->token($token);
        return $this->store($binding, static function (&$record) use ($pin, $receipt): array {
            if (!is_array($record) || !hash_equals($record['tokenHash'], $pin)
                || !in_array($record['state'], ['CLAIMED', 'DONE'], true)) throw new DomainException('Approval cannot complete');
            $keys = array_keys($receipt); sort($keys);
            if ($keys !== ['replyId', 'ticketId'] || !is_int($receipt['replyId']) || $receipt['replyId'] < 1
                || !is_int($receipt['ticketId']) || $receipt['ticketId'] !== $record['ticketId']) throw new DomainException('Invalid verified receipt');
            if ($record['state'] === 'DONE' && $record['receipt'] !== $receipt) throw new DomainException('Receipt mismatch');
            $record['state'] = 'DONE'; $record['receipt'] = $receipt; unset($record['body']);
            return $receipt;
        });
    }

    public function assertClaim(array $binding, string $token, int $ticketId, string $snapshot, string $body, int $now): void
    {
        $pin = $this->token($token);
        $this->store($binding, static function (&$record) use ($pin, $ticketId, $snapshot, $body, $now): void {
            if (!is_array($record) || $record['state'] !== 'CLAIMED' || !hash_equals($record['tokenHash'], $pin)
                || $record['ticketId'] !== $ticketId || !hash_equals($record['snapshot'], $snapshot)
                || !hash_equals($record['contentHash'], hash('sha256', $body))
                || $now < $record['issuedAt'] || $now >= $record['expiresAt']) {
                throw new DomainException('Claim no longer authorizes this exact reply');
            }
        });
    }

    public function unknown(array $binding, string $token): void
    {
        $pin = $this->token($token);
        $this->store($binding, static function (&$record) use ($pin): void {
            if (!is_array($record) || !hash_equals($record['tokenHash'], $pin)) throw new DomainException('Approval not found');
            if ($record['state'] === 'CLAIMED') { $record['state'] = 'UNKNOWN'; unset($record['body']); }
        });
    }

    public function cancel(array $binding, string $token): void
    {
        $pin = $this->token($token);
        $this->store($binding, static function (&$record) use ($pin): void {
            if (!is_array($record) || !hash_equals($record['tokenHash'], $pin)) throw new DomainException('Approval not found');
            if ($record['state'] !== 'READY') throw new DomainException('Started send cannot be cancelled');
            $record['state'] = 'CANCELLED'; unset($record['body']);
        });
    }

    public function inspect(array $binding, int $now): array
    {
        try {
            return $this->store($binding, static function (&$record) use ($now): array {
                if ($record['state'] === 'READY' && ($now < $record['issuedAt'] || $now >= $record['expiresAt'])) {
                    $record['state'] = 'EXPIRED'; unset($record['body']);
                }
                $out = ['state'=>$record['state'], 'ticketId'=>$record['ticketId']];
                if ($record['state'] === 'DONE') $out['receipt'] = $record['receipt'];
                return $out;
            });
        } catch (DomainException $error) {
            if ($error->getMessage() === 'Approval not found') return ['state'=>'NONE'];
            throw $error;
        }
    }

    // Only the trusted business adapter can establish a definitive pre-write rejection.
    public function rejected(array $binding, string $token): void
    {
        $pin = $this->token($token);
        $this->store($binding, static function (&$record) use ($pin): void {
            if (!is_array($record) || !hash_equals($record['tokenHash'], $pin) || $record['state'] !== 'CLAIMED') {
                throw new DomainException('Started approval cannot be rejected in this state');
            }
            $record['state'] = 'CANCELLED'; unset($record['body']);
        });
    }
}
