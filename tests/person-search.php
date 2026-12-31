<?php
declare(strict_types=1);
// Exercise the websocket command with a captured query and synthetic IDs.
namespace GDO\Core {
    class GDO { public static function escapeS(string $value): string { return $value; } }
}
namespace GDO\LinkUUp {
    abstract class LUPWS_Command {}
    class LUP_Global { public static function fullUserPayload(int $id): string {return "$id|";} }
}
namespace GDO\User {
    class GDO_User {
        public static array $query = [], $rows = [];
        public static int $runs = 0;
        public static function table(): self { return new self(); }
        public function select($field): self { self::$query['field']=$field; return $this; }
        public function where($clause): self { self::$query['where']=$clause; return $this; }
        public function order($order): self { self::$query['order']=$order; return $this; }
        public function limit($limit): self { self::$query['limit']=$limit; return $this; }
        public function uncached(): self {return $this;}
        public function exec(): self {self::$runs++; return $this;}
        public function fetchVar(): ?int {return array_shift(self::$rows);}
    }
}
namespace GDO\Websocket\Server {
    class GWS_Commands {
        public static array $commands = [];
        public static function register($id,$cmd): void {self::$commands[$id]=$cmd;}
    }
    class GWS_Message {
        public array $sent=[];
        public function __construct(private bool $member, private string $text) {}
        public function user(): self {return $this;}
        public function isMember(): bool {return $this->member;}
        public function readString(): string {return $this->text;}
        public function cmd(): int {return 0x1161;}
        public function replyBinary(int $id,string $data): void {$this->sent[]=[$id,$data];}
        public function rplyError($error): void {$this->sent[]=$error;}
    }
    class GWS_Global { public static function getOrLoadUserById(int $id): int {return $id;} }
}
namespace {
    use GDO\User\GDO_User;
    use GDO\Websocket\Server\{GWS_Message,GWS_Commands};
    require dirname(__DIR__).'/Websocket/LUPWS_UserSearch.php';
    $cmd = GWS_Commands::$commands[0x1161];
    $msg = new GWS_Message(false, 'Test');
    $cmd->execute($msg);
    if ($msg->sent !== ['err_members_only'] || GDO_User::$runs !== 0) throw new LogicException('Membership guard');
    foreach ([['Missing', [], ''], ['Test', [4,3,2], '4|3|2|']] as [$text,$rows,$expected]) {
        $msg = new GWS_Message(true, $text);
        GDO_User::$rows=$rows;
        GDO_User::$runs=0;
        $cmd->execute($msg);
        $query=GDO_User::$query;
        if (GDO_User::$runs!==1 || $msg->sent!==[[0x1161,$expected]] ||
            $query['limit']!==20 || $query['field']!=='user_id' ||
            !preg_match('/\)\s+ASC,\s+user_name ASC/i',$query['order'])) {
            throw new LogicException('Search must execute once with valid ordering and reply even when empty.');
        }
        echo json_encode($query, JSON_THROW_ON_ERROR), "\n";
    }
}
