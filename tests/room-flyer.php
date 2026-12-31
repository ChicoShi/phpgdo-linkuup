<?php
declare(strict_types=1);
// Standalone visibility and destination checks. No database or user session.
namespace GDO\User {
    class GDO_User {
        public static self $current;
        public function __construct(private bool $staff) {}
        public function isStaff(): bool { return $this->staff; }
        public static function current(): self {return self::$current;}
    }
}
namespace GDO\Table { class MethodQueryTable {} }
namespace GDO\Core {
    class Method {
        public function __construct(private bool $chat = false) {}
        public function gdoParameterValue(string $key): bool {
            if ($key !== 'chat') throw new \RuntimeException('Unexpected parameter');
            return $this->chat;
        }
    }
}
namespace GDO\LinkUUp {
    class GDT_RoomEditID {
        public static function make(string $key): static { return new static(); }
        public function label(string $key): static { return $this; }
    }
    class GDT_RoomFlyer extends GDT_RoomEditID {}
    class LUP_Room {
        public static function table(): self { return new self(); }
        public function gdoColumn(string $key): string {return $key;}
        public function getID(): int {return 4;}
        public function url_chat(): string {return 'https://example.test/#!/location/4/chat';}
    }
    class Module_LinkUUp {
        public static function instance(): self {return new self();}
        public function cfgAppUrl(): string {return 'https://example.test/';}
    }
}
namespace {
    use GDO\User\GDO_User;
    use GDO\LinkUUp\{GDT_RoomFlyer,LUP_Room};
    use GDO\LinkUUp\Method\{Rooms,RoomFlyer,QRForRoom};
    if (PHP_SAPI !== 'cli') exit;
    foreach (['Rooms','RoomFlyer','QRForRoom'] as $name) require dirname(__DIR__)."/Method/$name.php";
    if ((new RoomFlyer())->getPermission() !== 'staff') throw new RuntimeException('Unexpected print permission');
    foreach ([true, false] as $staff) {
        GDO_User::$current = new GDO_User($staff);
        $buttons = array_filter((new Rooms())->gdoHeaders(), fn($x) => $x instanceof GDT_RoomFlyer);
        if (count($buttons) !== (int)$staff) throw new RuntimeException('Print action and role disagree');
    }
    echo "OK Print action restricted to staff\n";
    $target = new ReflectionMethod(QRForRoom::class, 'getQRCodeContent');
    foreach ([false, true] as $chat) {
        $url = $target->invoke(new QRForRoom($chat), new LUP_Room());
        $expected = 'https://example.test/#!/location/4' . ($chat ? '/chat' : '');
        if ($url !== $expected) throw new RuntimeException('Unexpected QR target');
        echo "OK $url\n";
    }
}
