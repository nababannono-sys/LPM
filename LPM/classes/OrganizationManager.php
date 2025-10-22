<?php
require_once __DIR__ . '/../includes/functions.php';

class OrganizationManager {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function addMember($data) {
        $conn = $this->db->getConnection();

        // Validate required fields
        $required = ['name', 'position', 'level'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field $field harus diisi"];
            }
        }

        // Handle photo upload
        $photo = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile($_FILES['photo'], ['jpg', 'jpeg', 'png'], 2 * 1024 * 1024); // 2MB max
            if (!$uploadResult['success']) {
                return ['success' => false, 'message' => 'Gagal upload foto: ' . $uploadResult['message']];
            }
            $photo = $uploadResult['filename'];
        }

        $sql = "INSERT INTO organization_structure 
                (name, position, level, parent_id, photo, email, phone, description, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([
            $data['name'],
            $data['position'],
            $data['level'],
            $data['parent_id'] ?? null,
            $photo,
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);

        if ($success) {
            $member_id = $conn->lastInsertId();
            
            // Log activity
            logActivity('add_organization_member', 'organization_structure', $member_id);
            
            return ['success' => true, 'member_id' => $member_id, 'message' => 'Anggota organisasi berhasil ditambahkan'];
        }

        return ['success' => false, 'message' => 'Gagal menambahkan anggota organisasi'];
    }

    public function updateMember($member_id, $data) {
        $conn = $this->db->getConnection();

        // Check if member exists
        $sql = "SELECT * FROM organization_structure WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$member_id]);
        $member = $stmt->fetch();

        if (!$member) {
            return ['success' => false, 'message' => 'Anggota tidak ditemukan'];
        }

        // Handle photo upload if new photo is provided
        $photo = $member['photo'];
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            // Delete old photo
            if ($photo && file_exists(UPLOAD_PATH . $photo)) {
                unlink(UPLOAD_PATH . $photo);
            }

            $uploadResult = uploadFile($_FILES['photo'], ['jpg', 'jpeg', 'png'], 2 * 1024 * 1024);
            if (!$uploadResult['success']) {
                return ['success' => false, 'message' => 'Gagal upload foto: ' . $uploadResult['message']];
            }
            $photo = $uploadResult['filename'];
        }

        $sql = "UPDATE organization_structure 
                SET name = ?, position = ?, level = ?, parent_id = ?, photo = ?, 
                    email = ?, phone = ?, description = ?, is_active = ? 
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([
            $data['name'] ?? $member['name'],
            $data['position'] ?? $member['position'],
            $data['level'] ?? $member['level'],
            $data['parent_id'] ?? $member['parent_id'],
            $photo,
            $data['email'] ?? $member['email'],
            $data['phone'] ?? $member['phone'],
            $data['description'] ?? $member['description'],
            $data['is_active'] ?? $member['is_active'],
            $member_id
        ]);

        if ($success) {
            // Log activity
            logActivity('update_organization_member', 'organization_structure', $member_id);
            
            return ['success' => true, 'message' => 'Anggota organisasi berhasil diperbarui'];
        }

        return ['success' => false, 'message' => 'Gagal memperbarui anggota organisasi'];
    }

    public function deleteMember($member_id) {
        $conn = $this->db->getConnection();

        // Check if member exists
        $sql = "SELECT * FROM organization_structure WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$member_id]);
        $member = $stmt->fetch();

        if (!$member) {
            return ['success' => false, 'message' => 'Anggota tidak ditemukan'];
        }

        // Check if member has children
        $sql = "SELECT COUNT(*) as child_count FROM organization_structure WHERE parent_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$member_id]);
        $childCount = $stmt->fetch()['child_count'];

        if ($childCount > 0) {
            return ['success' => false, 'message' => 'Anggota ini memiliki anggota bawahan, hapus bawahan terlebih dahulu'];
        }

        // Delete photo if exists
        if ($member['photo'] && file_exists(UPLOAD_PATH . $member['photo'])) {
            unlink(UPLOAD_PATH . $member['photo']);
        }

        $sql = "DELETE FROM organization_structure WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([$member_id]);

        if ($success) {
            // Log activity
            logActivity('delete_organization_member', 'organization_structure', $member_id);
            
            return ['success' => true, 'message' => 'Anggota organisasi berhasil dihapus'];
        }

        return ['success' => false, 'message' => 'Gagal menghapus anggota organisasi'];
    }

    public function getMember($member_id) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    os.*,
                    parent.name as parent_name,
                    parent.position as parent_position
                FROM organization_structure os
                LEFT JOIN organization_structure parent ON os.parent_id = parent.id
                WHERE os.id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$member_id]);
        return $stmt->fetch();
    }

    public function getMembers($filters = []) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    os.*,
                    parent.name as parent_name,
                    parent.position as parent_position,
                    COUNT(child.id) as child_count
                FROM organization_structure os
                LEFT JOIN organization_structure parent ON os.parent_id = parent.id
                LEFT JOIN organization_structure child ON os.id = child.parent_id
                WHERE 1=1";

        $params = [];

        if (isset($filters['level'])) {
            $sql .= " AND os.level = ?";
            $params[] = $filters['level'];
        }

        if (isset($filters['parent_id'])) {
            $sql .= " AND os.parent_id = ?";
            $params[] = $filters['parent_id'];
        }

        if (isset($filters['is_active'])) {
            $sql .= " AND os.is_active = ?";
            $params[] = $filters['is_active'];
        }

        if (isset($filters['search'])) {
            $sql .= " AND (os.name LIKE ? OR os.position LIKE ? OR os.email LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " GROUP BY os.id ORDER BY os.level, os.name";

        if (isset($filters['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = $filters['limit'];
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getOrganizationHierarchy($parent_id = null) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    os.*,
                    COUNT(child.id) as child_count
                FROM organization_structure os
                LEFT JOIN organization_structure child ON os.id = child.parent_id
                WHERE os.parent_id " . ($parent_id === null ? "IS NULL" : "= ?") . "
                AND os.is_active = TRUE
                GROUP BY os.id
                ORDER BY os.level, os.name";

        $stmt = $conn->prepare($sql);
        if ($parent_id !== null) {
            $stmt->execute([$parent_id]);
        } else {
            $stmt->execute();
        }
        $members = $stmt->fetchAll();

        // Recursively get children
        foreach ($members as &$member) {
            if ($member['child_count'] > 0) {
                $member['children'] = $this->getOrganizationHierarchy($member['id']);
            }
        }

        return $members;
    }

    public function getOrganizationStatistics() {
        $conn = $this->db->getConnection();

        $statistics = [];

        // Count by level
        $sql = "SELECT level, COUNT(*) as count FROM organization_structure WHERE is_active = TRUE GROUP BY level";
        $stmt = $conn->query($sql);
        $statistics['by_level'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Total members
        $sql = "SELECT COUNT(*) as total FROM organization_structure WHERE is_active = TRUE";
        $statistics['total_active'] = $conn->query($sql)->fetch()['total'];

        // Total inactive
        $sql = "SELECT COUNT(*) as total FROM organization_structure WHERE is_active = FALSE";
        $statistics['total_inactive'] = $conn->query($sql)->fetch()['total'];

        // Members with photos
        $sql = "SELECT COUNT(*) as total FROM organization_structure WHERE photo IS NOT NULL AND photo != ''";
        $statistics['with_photos'] = $conn->query($sql)->fetch()['total'];

        // Recent members (last 30 days)
        $sql = "SELECT COUNT(*) as total FROM organization_structure 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $statistics['recent'] = $conn->query($sql)->fetch()['total'];

        return $statistics;
    }

    public function searchMembers($keyword, $limit = 10) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    os.*,
                    parent.name as parent_name
                FROM organization_structure os
                LEFT JOIN organization_structure parent ON os.parent_id = parent.id
                WHERE (os.name LIKE ? OR os.position LIKE ? OR os.email LIKE ?)
                AND os.is_active = TRUE
                ORDER BY os.name
                LIMIT ?";

        $keyword = '%' . $keyword . '%';
        $stmt = $conn->prepare($sql);
        $stmt->execute([$keyword, $keyword, $keyword, $limit]);
        return $stmt->fetchAll();
    }

    public function updateMemberPhoto($member_id, $photo_file) {
        $conn = $this->db->getConnection();

        // Get current photo
        $sql = "SELECT photo FROM organization_structure WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$member_id]);
        $member = $stmt->fetch();

        if (!$member) {
            return ['success' => false, 'message' => 'Anggota tidak ditemukan'];
        }

        // Delete old photo if exists
        if ($member['photo'] && file_exists(UPLOAD_PATH . $member['photo'])) {
            unlink(UPLOAD_PATH . $member['photo']);
        }

        // Upload new photo
        $uploadResult = uploadFile($photo_file, ['jpg', 'jpeg', 'png'], 2 * 1024 * 1024);
        if (!$uploadResult['success']) {
            return ['success' => false, 'message' => 'Gagal upload foto: ' . $uploadResult['message']];
        }

        $sql = "UPDATE organization_structure SET photo = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([$uploadResult['filename'], $member_id]);

        if ($success) {
            // Log activity
            logActivity('update_member_photo', 'organization_structure', $member_id);
            
            return ['success' => true, 'photo' => $uploadResult['filename'], 'message' => 'Foto berhasil diperbarui'];
        }

        return ['success' => false, 'message' => 'Gagal memperbarui foto'];
    }

    public function getMembersByLevel($level) {
        $conn = $this->db->getConnection();

        $sql = "SELECT * FROM organization_structure 
                WHERE level = ? AND is_active = TRUE 
                ORDER BY name";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$level]);
        return $stmt->fetchAll();
    }

    public function getAvailableParents($exclude_id = null) {
        $conn = $this->db->getConnection();

        $sql = "SELECT * FROM organization_structure 
                WHERE is_active = TRUE";

        if ($exclude_id) {
            $sql .= " AND id != ?";
        }

        $sql .= " ORDER BY level, name";

        $stmt = $conn->prepare($sql);
        if ($exclude_id) {
            $stmt->execute([$exclude_id]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    public function exportToCSV($filters = []) {
        $members = $this->getMembers($filters);

        $csv = "ID,Name,Position,Level,Parent,Email,Phone,Description,Status,Created Date\n";

        foreach ($members as $member) {
            $csv .= implode(',', [
                $member['id'],
                '"' . $member['name'] . '"',
                '"' . $member['position'] . '"',
                $member['level'],
                '"' . ($member['parent_name'] ?? '-') . '"',
                '"' . ($member['email'] ?? '-') . '"',
                '"' . ($member['phone'] ?? '-') . '"',
                '"' . ($member['description'] ?? '-') . '"',
                $member['is_active'] ? 'Active' : 'Inactive',
                $member['created_at']
            ]) . "\n";
        }

        return $csv;
    }

    public function importFromCSV($file) {
        $handle = fopen($file, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Gagal membaca file CSV'];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            return ['success' => false, 'message' => 'File CSV kosong'];
        }

        $requiredColumns = ['Name', 'Position', 'Level'];
        foreach ($requiredColumns as $col) {
            if (!in_array($col, $header)) {
                return ['success' => false, 'message' => "Kolom $col tidak ditemukan dalam CSV"];
            }
        }

        $imported = 0;
        $errors = [];

        while (($row = fgetcsv($handle)) !== FALSE) {
            $data = array_combine($header, $row);

            $result = $this->addMember([
                'name' => $data['Name'],
                'position' => $data['Position'],
                'level' => $data['Level'],
                'parent_id' => $data['Parent ID'] ?? null,
                'email' => $data['Email'] ?? null,
                'phone' => $data['Phone'] ?? null,
                'description' => $data['Description'] ?? null,
                'is_active' => ($data['Status'] ?? 'Active') === 'Active'
            ]);

            if ($result['success']) {
                $imported++;
            } else {
                $errors[] = "Baris " . ($imported + 2) . ": " . $result['message'];
            }
        }

        fclose($handle);

        return [
            'success' => true,
            'imported' => $imported,
            'errors' => $errors,
            'message' => "Berhasil mengimpor $imported anggota dari CSV"
        ];
    }

    public function optimizePhoto($photo_path, $max_width = 300, $max_height = 400) {
        if (!file_exists($photo_path)) {
            return ['success' => false, 'message' => 'File foto tidak ditemukan'];
        }

        $imageInfo = getimagesize($photo_path);
        if (!$imageInfo) {
            return ['success' => false, 'message' => 'File bukan gambar yang valid'];
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $type = $imageInfo[2];

        // Calculate new dimensions
        $ratio = min($max_width / $width, $max_height / $height);
        $new_width = $width * $ratio;
        $new_height = $height * $ratio;

        // Create image resource
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($photo_path);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($photo_path);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($photo_path);
                break;
            default:
                return ['success' => false, 'message' => 'Tipe gambar tidak didukung'];
        }

        // Create new image
        $new_image = imagecreatetruecolor($new_width, $new_height);
        
        // Preserve transparency for PNG
        if ($type == IMAGETYPE_PNG) {
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
            $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
            imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
        }

        // Resize image
        imagecopyresampled($new_image, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

        // Save optimized image
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($new_image, $photo_path, 85);
                break;
            case IMAGETYPE_PNG:
                imagepng($new_image, $photo_path, 8);
                break;
            case IMAGETYPE_GIF:
                imagegif($new_image, $photo_path);
                break;
        }

        // Free memory
        imagedestroy($source);
        imagedestroy($new_image);

        return ['success' => true, 'message' => 'Foto berhasil dioptimalkan'];
    }
}
?>