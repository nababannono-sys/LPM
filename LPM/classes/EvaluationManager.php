<?php
require_once __DIR__ . '/../includes/functions.php';

class EvaluationManager {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function createEvaluation($program_id, $evaluator_id, $criteria_id, $score, $comments = null, $attachment = null) {
        $conn = $this->db->getConnection();

        // Validate score
        if ($score < 0 || $score > 100) {
            return ['success' => false, 'message' => 'Skor harus antara 0-100'];
        }

        // Check if evaluation already exists
        $sql = "SELECT id FROM evaluations 
                WHERE program_id = ? AND evaluator_id = ? AND criteria_id = ? AND status != 'rejected'";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$program_id, $evaluator_id, $criteria_id]);
        
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Evaluasi untuk kriteria ini sudah ada'];
        }

        $sql = "INSERT INTO evaluations (program_id, evaluator_id, criteria_id, score, comments, attachment) 
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([$program_id, $evaluator_id, $criteria_id, $score, $comments, $attachment]);

        if ($success) {
            $evaluation_id = $conn->lastInsertId();
            
            // Log activity
            logActivity('create_evaluation', 'evaluations', $evaluation_id);
            
            // Create notification
            $this->createEvaluationNotification($program_id, $evaluator_id, 'created');
            
            return ['success' => true, 'evaluation_id' => $evaluation_id, 'message' => 'Evaluasi berhasil dibuat'];
        }

        return ['success' => false, 'message' => 'Gagal membuat evaluasi'];
    }

    public function submitEvaluation($evaluation_id, $evaluator_id) {
        $conn = $this->db->getConnection();

        // Check if evaluation belongs to evaluator
        $sql = "SELECT * FROM evaluations WHERE id = ? AND evaluator_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$evaluation_id, $evaluator_id]);
        $evaluation = $stmt->fetch();

        if (!$evaluation) {
            return ['success' => false, 'message' => 'Evaluasi tidak ditemukan'];
        }

        if ($evaluation['status'] !== 'draft') {
            return ['success' => false, 'message' => 'Evaluasi sudah disubmit sebelumnya'];
        }

        $sql = "UPDATE evaluations 
                SET status = 'submitted', evaluation_date = NOW() 
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([$evaluation_id]);

        if ($success) {
            // Log activity
            logActivity('submit_evaluation', 'evaluations', $evaluation_id);
            
            // Create notification for admin/manager
            $this->createEvaluationNotification($evaluation['program_id'], $evaluator_id, 'submitted');
            
            return ['success' => true, 'message' => 'Evaluasi berhasil disubmit'];
        }

        return ['success' => false, 'message' => 'Gagal submit evaluasi'];
    }

    public function approveEvaluation($evaluation_id, $manager_id, $notes = null) {
        $conn = $this->db->getConnection();

        // Check if manager has permission
        if (!hasRole(['admin', 'manager'])) {
            return ['success' => false, 'message' => 'Tidak memiliki izin untuk menyetujui'];
        }

        $sql = "SELECT * FROM evaluations WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$evaluation_id]);
        $evaluation = $stmt->fetch();

        if (!$evaluation) {
            return ['success' => false, 'message' => 'Evaluasi tidak ditemukan'];
        }

        if ($evaluation['status'] !== 'submitted') {
            return ['success' => false, 'message' => 'Evaluasi belum disubmit atau sudah diproses'];
        }

        $sql = "UPDATE evaluations 
                SET status = 'approved', evaluation_date = NOW() 
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([$evaluation_id]);

        if ($success) {
            // Log activity
            logActivity('approve_evaluation', 'evaluations', $evaluation_id, null, ['notes' => $notes]);
            
            // Create notification for evaluator
            $this->createEvaluationNotification($evaluation['program_id'], $evaluation['evaluator_id'], 'approved');
            
            // Update program accreditation status if all evaluations are approved
            $this->updateProgramAccreditationStatus($evaluation['program_id']);
            
            return ['success' => true, 'message' => 'Evaluasi berhasil disetujui'];
        }

        return ['success' => false, 'message' => 'Gagal menyetujui evaluasi'];
    }

    public function rejectEvaluation($evaluation_id, $manager_id, $rejection_reason) {
        $conn = $this->db->getConnection();

        // Check if manager has permission
        if (!hasRole(['admin', 'manager'])) {
            return ['success' => false, 'message' => 'Tidak memiliki izin untuk menolak'];
        }

        $sql = "SELECT * FROM evaluations WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$evaluation_id]);
        $evaluation = $stmt->fetch();

        if (!$evaluation) {
            return ['success' => false, 'message' => 'Evaluasi tidak ditemukan'];
        }

        if ($evaluation['status'] !== 'submitted') {
            return ['success' => false, 'message' => 'Evaluasi belum disubmit atau sudah diproses'];
        }

        $sql = "UPDATE evaluations 
                SET status = 'rejected', comments = CONCAT(comments, '\n\nDitolak: ', ?) 
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $success = $stmt->execute([$rejection_reason, $evaluation_id]);

        if ($success) {
            // Log activity
            logActivity('reject_evaluation', 'evaluations', $evaluation_id, null, ['reason' => $rejection_reason]);
            
            // Create notification for evaluator
            $this->createEvaluationNotification($evaluation['program_id'], $evaluation['evaluator_id'], 'rejected', $rejection_reason);
            
            return ['success' => true, 'message' => 'Evaluasi berhasil ditolak'];
        }

        return ['success' => false, 'message' => 'Gagal menolak evaluasi'];
    }

    public function getEvaluation($evaluation_id) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    e.*,
                    ap.program_name,
                    ap.program_code,
                    ec.criteria_name,
                    ec.category,
                    ec.max_score,
                    u.full_name as evaluator_name,
                    u.department as evaluator_department
                FROM evaluations e
                JOIN accreditation_programs ap ON e.program_id = ap.id
                JOIN evaluation_criteria ec ON e.criteria_id = ec.id
                JOIN users u ON e.evaluator_id = u.id
                WHERE e.id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$evaluation_id]);
        return $stmt->fetch();
    }

    public function getEvaluations($filters = []) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    e.*,
                    ap.program_name,
                    ap.program_code,
                    ec.criteria_name,
                    ec.category,
                    u.full_name as evaluator_name
                FROM evaluations e
                JOIN accreditation_programs ap ON e.program_id = ap.id
                JOIN evaluation_criteria ec ON e.criteria_id = ec.id
                JOIN users u ON e.evaluator_id = u.id
                WHERE 1=1";

        $params = [];

        if (isset($filters['program_id'])) {
            $sql .= " AND e.program_id = ?";
            $params[] = $filters['program_id'];
        }

        if (isset($filters['evaluator_id'])) {
            $sql .= " AND e.evaluator_id = ?";
            $params[] = $filters['evaluator_id'];
        }

        if (isset($filters['status'])) {
            $sql .= " AND e.status = ?";
            $params[] = $filters['status'];
        }

        if (isset($filters['criteria_id'])) {
            $sql .= " AND e.criteria_id = ?";
            $params[] = $filters['criteria_id'];
        }

        $sql .= " ORDER BY e.evaluation_date DESC";

        if (isset($filters['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = $filters['limit'];
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function calculateAccreditationScore($program_id) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    ec.weight,
                    e.score,
                    ec.max_score
                FROM evaluations e
                JOIN evaluation_criteria ec ON e.criteria_id = ec.id
                WHERE e.program_id = ? AND e.status = 'approved'";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$program_id]);
        $evaluations = $stmt->fetchAll();

        if (empty($evaluations)) {
            return 0;
        }

        $totalWeightedScore = 0;
        $totalWeight = 0;

        foreach ($evaluations as $evaluation) {
            $normalizedScore = ($evaluation['score'] / $evaluation['max_score']) * 100;
            $totalWeightedScore += $normalizedScore * $evaluation['weight'];
            $totalWeight += $evaluation['weight'];
        }

        return $totalWeight > 0 ? round($totalWeightedScore / $totalWeight, 2) : 0;
    }

    public function getPendingEvaluations($user_id = null) {
        $conn = $this->db->getConnection();

        $sql = "SELECT 
                    e.*,
                    ap.program_name,
                    ap.program_code,
                    ec.criteria_name,
                    ec.category
                FROM evaluations e
                JOIN accreditation_programs ap ON e.program_id = ap.id
                JOIN evaluation_criteria ec ON e.criteria_id = ec.id
                WHERE e.status = 'submitted'";

        $params = [];

        if ($user_id && hasRole(['evaluator'])) {
            $sql .= " AND e.evaluator_id = ?";
            $params[] = $user_id;
        }

        $sql .= " ORDER BY e.evaluation_date ASC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function updateProgramAccreditationStatus($program_id) {
        $conn = $this->db->getConnection();

        // Check if all evaluations are approved
        $sql = "SELECT COUNT(*) as total_criteria FROM evaluation_criteria WHERE is_active = TRUE";
        $totalCriteria = $conn->query($sql)->fetch()['total_criteria'];

        $sql = "SELECT COUNT(DISTINCT criteria_id) as approved_criteria
                FROM evaluations
                WHERE program_id = ? AND status = 'approved'";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$program_id]);
        $approvedCriteria = $stmt->fetch()['approved_criteria'];

        if ($approvedCriteria >= $totalCriteria) {
            // All criteria have been approved, update program status
            $sql = "UPDATE accreditation_programs 
                    SET current_status = 'certified' 
                    WHERE id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([$program_id]);

            // Log activity
            logActivity('program_certified', 'accreditation_programs', $program_id);
            
            // Create notification
            $this->createProgramNotification($program_id, 'certified');
        }
    }

    private function createEvaluationNotification($program_id, $user_id, $action, $additional_info = null) {
        $conn = $this->db->getConnection();

        // Get program info
        $sql = "SELECT program_name FROM accreditation_programs WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$program_id]);
        $program = $stmt->fetch();

        if (!$program) return;

        $titles = [
            'created' => 'Evaluasi Baru Dibuat',
            'submitted' => 'Evaluasi Disubmit',
            'approved' => 'Evaluasi Disetujui',
            'rejected' => 'Evaluasi Ditolak'
        ];

        $messages = [
            'created' => "Evaluasi untuk program {$program['program_name']} telah dibuat.",
            'submitted' => "Evaluasi untuk program {$program['program_name']} telah disubmit dan menunggu persetujuan.",
            'approved' => "Evaluasi untuk program {$program['program_name']} telah disetujui.",
            'rejected' => "Evaluasi untuk program {$program['program_name']} telah ditolak. Alasan: " . ($additional_info ?? '-')
        ];

        $types = [
            'created' => 'info',
            'submitted' => 'warning',
            'approved' => 'success',
            'rejected' => 'error'
        ];

        createNotification(
            $user_id,
            $titles[$action],
            $messages[$action],
            $types[$action],
            $program_id,
            'accreditation_program'
        );
    }

    private function createProgramNotification($program_id, $status) {
        $conn = $this->db->getConnection();

        // Get all admin users
        $sql = "SELECT id FROM users WHERE role = 'admin' OR role = 'manager'";
        $admins = $conn->query($sql)->fetchAll();

        // Get program info
        $sql = "SELECT program_name FROM accreditation_programs WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$program_id]);
        $program = $stmt->fetch();

        if (!$program) return;

        $title = "Program Tersertifikasi";
        $message = "Program {$program['program_name']} telah berhasil tersertifikasi.";

        foreach ($admins as $admin) {
            createNotification(
                $admin['id'],
                $title,
                $message,
                'success',
                $program_id,
                'accreditation_program'
            );
        }
    }
}
?>