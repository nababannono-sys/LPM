<?php
require_once __DIR__ . '/../includes/functions.php';

class Reports {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Generate monthly accreditation report
     */
    public function generateMonthlyAccreditationReport($month, $year) {
        $sql = "SELECT 
                    ap.program_name,
                    ap.program_code,
                    ap.faculty,
                    ap.current_status,
                    ap.target_date,
                    COUNT(e.id) as evaluation_count,
                    AVG(e.score) as average_score
                FROM accreditation_programs ap
                LEFT JOIN evaluations e ON ap.id = e.program_id
                WHERE MONTH(ap.created_at) = ? AND YEAR(ap.created_at) = ?
                GROUP BY ap.id
                ORDER BY ap.program_name";
        
        $stmt = $this->db->query($sql, [$month, $year]);
        return $stmt ? $stmt->fetchAll() : [];
    }
    
    /**
     * Generate evaluation statistics report
     */
    public function generateEvaluationStatisticsReport($startDate, $endDate) {
        $sql = "SELECT 
                    ec.criteria_name,
                    ec.category,
                    COUNT(e.id) as total_evaluations,
                    AVG(e.score) as average_score,
                    MIN(e.score) as min_score,
                    MAX(e.score) as max_score
                FROM evaluation_criteria ec
                LEFT JOIN evaluations e ON ec.id = e.criteria_id
                WHERE e.evaluation_date BETWEEN ? AND ?
                GROUP BY ec.id
                ORDER BY average_score DESC";
        
        $stmt = $this->db->query($sql, [$startDate, $endDate]);
        return $stmt ? $stmt->fetchAll() : [];
    }
    
    /**
     * Generate dashboard metrics
     */
    public function getDashboardMetrics() {
        $metrics = [];
        
        // Total programs
        $sql = "SELECT COUNT(*) as total FROM accreditation_programs WHERE is_active = 1";
        $stmt = $this->db->query($sql);
        $metrics['total_programs'] = $stmt ? $stmt->fetchColumn() : 0;
        
        // Certified programs
        $sql = "SELECT COUNT(*) as total FROM accreditation_programs WHERE current_status = 'certified' AND is_active = 1";
        $stmt = $this->db->query($sql);
        $metrics['certified_programs'] = $stmt ? $stmt->fetchColumn() : 0;
        
        // In progress programs
        $sql = "SELECT COUNT(*) as total FROM accreditation_programs WHERE current_status IN ('preparation', 'submission', 'evaluation') AND is_active = 1";
        $stmt = $this->db->query($sql);
        $metrics['in_progress_programs'] = $stmt ? $stmt->fetchColumn() : 0;
        
        // Average score
        $sql = "SELECT AVG(score) as average FROM evaluations WHERE status = 'approved'";
        $stmt = $this->db->query($sql);
        $metrics['average_score'] = $stmt ? round($stmt->fetchColumn(), 2) : 0;
        
        // Recent evaluations
        $sql = "SELECT e.*, u.full_name as evaluator_name, ap.program_name 
                FROM evaluations e 
                JOIN users u ON e.evaluator_id = u.id 
                JOIN accreditation_programs ap ON e.program_id = ap.id 
                ORDER BY e.evaluation_date DESC LIMIT 5";
        $stmt = $this->db->query($sql);
        $metrics['recent_evaluations'] = $stmt ? $stmt->fetchAll() : [];
        
        // Pending evaluations
        $sql = "SELECT COUNT(*) as total FROM evaluations WHERE status = 'draft'";
        $stmt = $this->db->query($sql);
        $metrics['pending_evaluations'] = $stmt ? $stmt->fetchColumn() : 0;
        
        return $metrics;
    }
    
    /**
     * Generate evaluator performance report
     */
    public function generateEvaluatorPerformanceReport($startDate, $endDate) {
        $sql = "SELECT 
                    u.full_name,
                    u.department,
                    COUNT(e.id) as total_evaluations,
                    AVG(e.score) as average_score,
                    COUNT(CASE WHEN e.status = 'approved' THEN 1 END) as approved_count
                FROM users u
                LEFT JOIN evaluations e ON u.id = e.evaluator_id
                WHERE u.role = 'evaluator' 
                AND e.evaluation_date BETWEEN ? AND ?
                GROUP BY u.id
                ORDER BY total_evaluations DESC";
        
        $stmt = $this->db->query($sql, [$startDate, $endDate]);
        return $stmt ? $stmt->fetchAll() : [];
    }
    
    /**
     * Generate accreditation trends report
     */
    public function generateAccreditationTrendsReport($years = 5) {
        $currentYear = date('Y');
        $startYear = $currentYear - $years + 1;
        
        $sql = "SELECT 
                    YEAR(created_at) as year,
                    current_status,
                    COUNT(*) as count
                FROM accreditation_programs
                WHERE YEAR(created_at) BETWEEN ? AND ?
                GROUP BY YEAR(created_at), current_status
                ORDER BY year, current_status";
        
        $stmt = $this->db->query($sql, [$startYear, $currentYear]);
        return $stmt ? $stmt->fetchAll() : [];
    }
    
    /**
     * Export report to PDF
     */
    public function exportToPDF($reportData, $reportTitle, $fileName) {
        require_once __DIR__ . '/../vendor/autoload.php';
        
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 20,
            'margin_bottom' => 20,
        ]);
        
        // Header
        $html = '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .header { text-align: center; margin-bottom: 30px; }
                .title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }
                .subtitle { font-size: 14px; color: #666; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; font-weight: bold; }
                .footer { margin-top: 30px; text-align: right; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="title">' . htmlspecialchars($reportTitle) . '</div>
                <div class="subtitle">Lembaga Penjaminan Mutu - Universitas</div>
                <div class="subtitle">Generated on: ' . date('d F Y H:i:s') . '</div>
            </div>
        ';
        
        // Content based on report type
        if (isset($reportData['table'])) {
            $html .= '<table>';
            $html .= '<thead><tr>';
            foreach ($reportData['headers'] as $header) {
                $html .= '<th>' . htmlspecialchars($header) . '</th>';
            }
            $html .= '</tr></thead>';
            $html .= '<tbody>';
            foreach ($reportData['table'] as $row) {
                $html .= '<tr>';
                foreach ($row as $cell) {
                    $html .= '<td>' . htmlspecialchars($cell) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';
        }
        
        // Summary statistics
        if (isset($reportData['summary'])) {
            $html .= '<div style="margin-top: 30px;">';
            $html .= '<h3>Ringkasan</h3>';
            foreach ($reportData['summary'] as $key => $value) {
                $html .= '<p><strong>' . htmlspecialchars($key) . ':</strong> ' . htmlspecialchars($value) . '</p>';
            }
            $html .= '</div>';
        }
        
        $html .= '
            <div class="footer">
                <p>Dicetak oleh: ' . htmlspecialchars($_SESSION['full_name'] ?? 'System') . '</p>
            </div>
        </body>
        </html>
        ';
        
        $mpdf->WriteHTML($html);
        
        // Save to file
        $filePath = __DIR__ . '/../uploads/reports/' . $fileName;
        $mpdf->Output($filePath, 'F');
        
        return $filePath;
    }
    
    /**
     * Save report to database
     */
    public function saveReport($reportType, $title, $content, $filePath, $generatedBy) {
        $sql = "INSERT INTO reports (report_type, title, content, file_path, generated_by) 
                VALUES (?, ?, ?, ?, ?)";
        
        return $this->db->query($sql, [$reportType, $title, $content, $filePath, $generatedBy]);
    }
    
    /**
     * Get report by ID
     */
    public function getReportById($reportId) {
        $sql = "SELECT r.*, u.full_name as generated_by_name 
                FROM reports r 
                JOIN users u ON r.generated_by = u.id 
                WHERE r.id = ?";
        
        $stmt = $this->db->query($sql, [$reportId]);
        return $stmt ? $stmt->fetch() : null;
    }
    
    /**
     * Get all reports
     */
    public function getAllReports($limit = 50, $offset = 0) {
        $sql = "SELECT r.*, u.full_name as generated_by_name 
                FROM reports r 
                JOIN users u ON r.generated_by = u.id 
                ORDER BY r.generated_date DESC 
                LIMIT ? OFFSET ?";
        
        $stmt = $this->db->query($sql, [$limit, $offset]);
        return $stmt ? $stmt->fetchAll() : [];
    }
}
?>