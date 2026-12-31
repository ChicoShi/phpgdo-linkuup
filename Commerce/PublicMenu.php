<?php
declare(strict_types=1);
namespace GDO\LinkUUp\Commerce;

/** Anonymous card for the local pilot. Never return the operator's state. */
final class PublicMenu
{
    public static function read(\mysqli $db, string $roomId): array
    {
        // One snapshot for the venue, current operator approval and publication.
        $stmt = $db->prepare(<<<'SQL'
            SELECT r.room_name, r.room_owner, s.store_data,
                   (r.room_enabled = 1 AND r.room_deleted IS NULL AND
                    u.user_type = 'member' AND u.user_deleted IS NULL AND
                    EXISTS (SELECT 1 FROM lup_operatorapplication a
                            WHERE a.oa_room = r.room_id AND a.oa_user = r.room_owner
                              AND a.oa_status = 'approved')) AS eligible
              FROM lup_room r
              LEFT JOIN gdo_user u ON u.user_id = r.room_owner
              LEFT JOIN lup_gastro_store s ON s.store_id = 1
             WHERE r.room_id = ?
            SQL);
        $stmt->bind_param('s', $roomId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            throw new \RuntimeException('Unknown location', 403);
        }
        $store = json_decode($row['store_data'] ?? '{}', true, 64, JSON_THROW_ON_ERROR);
        $state = $store['rooms'][$roomId] ?? null;
        $eligible = (int)$row['eligible'] === 1
            && (string)($state['venue']['owner'] ?? '') === (string)$row['room_owner'];
        return self::project($roomId, $row['room_name'], $state, $eligible);
    }

    public static function project(string $id, string $name, ?array $state, bool $eligible): array
    {
        // No implicit publication of a draft, even if a legacy record accepts orders.
        $visible = $eligible && ($state['menuPublished'] ?? false) === true;
        $items = [];
        if ($visible) {
            $fields = array_flip(['id', 'name', 'category', 'description', 'allergens', 'priceCents', 'available']);
            foreach ($state['menu'] ?? [] as $item) {
                $items[] = array_intersect_key($item, $fields);
            }
        }
        return [
            'venue' => ['id' => $id, 'name' => $name],
            'menu' => $items, 'menuPublished' => $visible,
            'orderingEnabled' => $visible && ($state['orderingEnabled'] ?? false) === true,
            'readOnly' => true, 'canManage' => false, 'canOrder' => false,
            'orders' => [], 'tableCount' => 0, 'localPilot' => true,
        ];
    }
}
