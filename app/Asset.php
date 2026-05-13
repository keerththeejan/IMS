<?php
/**
 * Asset Model Class
 * Handles asset CRUD operations
 */

class Asset {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Blank serial numbers must be stored as NULL so UNIQUE(serial_number) allows many unknowns.
     */
    private function normalizeSerialNumber(array &$data): void {
        if (!array_key_exists('serial_number', $data)) {
            return;
        }
        $v = $data['serial_number'];
        if ($v === null || (is_string($v) && trim($v) === '')) {
            $data['serial_number'] = null;
        }
    }

    /**
     * Create asset
     */
    public function create($data) {
        try {
            $this->normalizeSerialNumber($data);

            // Generate asset ID
            if (empty($data['asset_id'])) {
                $data['asset_id'] = Helper::generateAssetId();
            }

            if (empty($data['barcode_value'])) {
                $data['barcode_value'] = $data['asset_id'];
            }

            $data['created_by'] = Session::getUser()['id'] ?? 1;
            $data['created_at'] = date('Y-m-d H:i:s');

            // Insert asset
            $assetId = $this->db->insert('assets', $data);

            // Generate QR code
            $qrGen = new QRCodeGenerator();
            $qrGen->generateForAsset($assetId, $data['item_name'] ?? '');

            // Log activity
            $this->logActivity('create', $assetId, null, $data);

            return ['success' => true, 'message' => 'Asset created successfully', 'asset_id' => $assetId];

        } catch (Exception $e) {
            Logger::error('Asset creation failed', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to create asset: ' . $e->getMessage()];
        }
    }

    /**
     * Get asset by ID
     */
    public function getById($assetId) {
        return $this->db->fetchOne(
            "SELECT a.*, c.name as category_name, r.name as room_name, s.name as supplier_name,
            qc.qr_code_value, qc.qr_image_path
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN rooms r ON a.room_id = r.id
            LEFT JOIN suppliers s ON a.supplier_id = s.id
            LEFT JOIN qr_codes qc ON a.id = qc.asset_id
            WHERE a.id = ? AND a.is_active = 1",
            [$assetId]
        );
    }

    /**
     * Get all assets with filters
     */
    public function getAll($filters = [], $page = 1, $perPage = ITEMS_PER_PAGE) {
        $where = 'a.is_active = 1';
        $params = [];

        // Apply filters
        if (!empty($filters['category_id'])) {
            $where .= ' AND a.category_id = ?';
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['status'])) {
            $where .= ' AND a.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['room_id'])) {
            $where .= ' AND a.room_id = ?';
            $params[] = $filters['room_id'];
        }

        if (!empty($filters['condition'])) {
            $where .= ' AND a.`condition` = ?';
            $params[] = $filters['condition'];
        }

        if (!empty($filters['search'])) {
            $where .= ' AND (a.item_name LIKE ? OR a.asset_id LIKE ? OR a.serial_number LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if (!empty($filters['department'])) {
            $where .= ' AND a.department = ?';
            $params[] = $filters['department'];
        }

        // Get total count
        $total = $this->db->count('assets a', $where, $params);

        // Get paginated results
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT a.*, c.name as category_name, r.name as room_name
                FROM assets a
                LEFT JOIN categories c ON a.category_id = c.id
                LEFT JOIN rooms r ON a.room_id = r.id
                WHERE $where
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?";

        $params[] = $perPage;
        $params[] = $offset;

        $assets = $this->db->fetchAll($sql, $params);
        $pagination = Helper::createPagination($total, $page, $perPage);

        return [
            'assets' => $assets,
            'pagination' => $pagination
        ];
    }

    /**
     * Update asset
     */
    public function update($assetId, $data) {
        try {
            $this->normalizeSerialNumber($data);

            $oldData = $this->getById($assetId);
            $data['updated_at'] = date('Y-m-d H:i:s');

            $this->db->update('assets', $data, 'id = ?', [$assetId]);

            // Log activity
            $this->logActivity('update', $assetId, $oldData, $data);

            return ['success' => true, 'message' => 'Asset updated successfully'];

        } catch (Exception $e) {
            Logger::error('Asset update failed', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to update asset: ' . $e->getMessage()];
        }
    }

    /**
     * Delete asset
     */
    public function delete($assetId) {
        try {
            $this->db->update('assets', ['is_active' => 0], 'id = ?', [$assetId]);
            $this->logActivity('delete', $assetId, null, null);

            return ['success' => true, 'message' => 'Asset deleted successfully'];

        } catch (Exception $e) {
            Logger::error('Asset deletion failed', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to delete asset'];
        }
    }

    /**
     * Search assets
     */
    public function search($query) {
        $q = '%' . $query . '%';
        return $this->db->fetchAll(
            "SELECT a.id, a.asset_id, a.item_name, a.serial_number, a.status, c.name as category
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            WHERE a.is_active = 1 AND (
                a.item_name LIKE ? OR
                a.asset_id LIKE ? OR
                a.serial_number LIKE ? OR
                a.qr_code_id LIKE ?
            )
            LIMIT 20",
            [$q, $q, $q, $q]
        );
    }

    /**
     * Get asset by QR code
     */
    public function getByQRCode($qrValue) {
        return $this->db->fetchOne(
            "SELECT a.* FROM assets a
            WHERE a.qr_code_id = ? AND a.is_active = 1",
            [$qrValue]
        );
    }

    /**
     * Update asset status
     */
    public function updateStatus($assetId, $newStatus) {
        $oldData = $this->getById($assetId);
        
        $this->db->update('assets', [
            'status' => $newStatus,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$assetId]);

        $this->logActivity('status_change', $assetId, ['old_status' => $oldData['status']], ['new_status' => $newStatus]);

        return ['success' => true, 'message' => 'Asset status updated'];
    }

    /**
     * Get statistics
     */
    public function getStatistics() {
        return [
            'total_assets' => $this->db->count('assets', 'is_active = 1'),
            'active_assets' => $this->db->count('assets', "is_active = 1 AND status = 'active'"),
            'in_use' => $this->db->count('assets', "is_active = 1 AND status = 'in_use'"),
            'damaged' => $this->db->count('assets', "is_active = 1 AND status = 'damaged'"),
            'missing' => $this->db->count('assets', "is_active = 1 AND status = 'missing'"),
            'under_repair' => $this->db->count('assets', "is_active = 1 AND status = 'repair'"),
            'surplus' => $this->db->count('assets', "is_active = 1 AND status = 'surplus'"),
            'deficiency' => $this->db->count('assets', "is_active = 1 AND status = 'deficiency'")
        ];
    }

    /**
     * Get assets by category
     */
    public function getByCategory($categoryId) {
        return $this->db->fetchAll(
            "SELECT a.id, a.asset_id, a.item_name, a.status, a.`condition`, COUNT(*) as count
            FROM assets a
            WHERE a.category_id = ? AND a.is_active = 1
            GROUP BY a.category_id",
            [$categoryId]
        );
    }

    /**
     * Get assets by location
     */
    public function getByLocation($roomId) {
        return $this->db->fetchAll(
            "SELECT a.*, c.name as category_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            WHERE a.room_id = ? AND a.is_active = 1
            ORDER BY a.item_name ASC",
            [$roomId]
        );
    }

    /**
     * Get assets by condition
     */
    public function getByCondition($condition) {
        return $this->db->fetchAll(
            "SELECT a.id, a.asset_id, a.item_name, a.status, a.`condition`
            FROM assets a
            WHERE a.`condition` = ? AND a.is_active = 1
            ORDER BY a.item_name ASC",
            [$condition]
        );
    }

    /**
     * Record asset movement
     */
    public function recordMovement($assetId, $fromRoomId, $toRoomId, $movementType, $notes = '') {
        try {
            $asset = $this->getById($assetId);

            $this->db->insert('asset_movements', [
                'asset_id' => $assetId,
                'from_room_id' => $fromRoomId,
                'to_room_id' => $toRoomId,
                'movement_type' => $movementType,
                'moved_date' => date('Y-m-d'),
                'moved_time' => date('H:i:s'),
                'old_status' => $asset['status'],
                'new_status' => $asset['status'],
                'notes' => $notes,
                'created_by' => Session::getUser()['id'] ?? 1
            ]);

            // Update asset location
            $this->db->update('assets', ['room_id' => $toRoomId], 'id = ?', [$assetId]);

            return ['success' => true, 'message' => 'Movement recorded successfully'];

        } catch (Exception $e) {
            Logger::error('Failed to record movement', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to record movement'];
        }
    }

    /**
     * Get movement history
     */
    public function getMovementHistory($assetId) {
        return $this->db->fetchAll(
            "SELECT am.*, fr.name as from_room, tr.name as to_room, u.first_name, u.last_name
            FROM asset_movements am
            LEFT JOIN rooms fr ON am.from_room_id = fr.id
            LEFT JOIN rooms tr ON am.to_room_id = tr.id
            LEFT JOIN users u ON am.created_by = u.id
            WHERE am.asset_id = ?
            ORDER BY am.created_at DESC",
            [$assetId]
        );
    }

    /**
     * Calculate depreciation
     */
    public function calculateDepreciation($assetId) {
        $asset = $this->getById($assetId);

        if (!$asset || !$asset['purchase_date'] || !$asset['asset_value']) {
            return null;
        }

        $purchaseDate = new DateTime($asset['purchase_date']);
        $today = new DateTime();
        $yearsOld = $today->diff($purchaseDate)->y;

        $depreciationRate = $asset['depreciation_rate'] / 100;
        $currentValue = $asset['asset_value'] * pow((1 - $depreciationRate), $yearsOld);

        return [
            'purchase_value' => $asset['asset_value'],
            'current_value' => $currentValue,
            'depreciation_amount' => $asset['asset_value'] - $currentValue,
            'depreciation_rate' => $asset['depreciation_rate'],
            'years_old' => $yearsOld
        ];
    }

    /**
     * Log activity
     */
    private function logActivity($action, $assetId, $oldData, $newData) {
        try {
            $this->db->insert('activity_logs', [
                'user_id' => Session::getUser()['id'] ?? 1,
                'action' => $action,
                'module' => 'assets',
                'record_id' => $assetId,
                'old_values' => $oldData ? json_encode($oldData) : null,
                'new_values' => $newData ? json_encode($newData) : null,
                'ip_address' => Helper::getIPAddress(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            Logger::debug('Failed to log activity', ['error' => $e->getMessage()]);
        }
    }
}
