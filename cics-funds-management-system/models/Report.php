<?php
class Report {
    private $conn;
    private $table_name = ""; // Reports don't have a dedicated table

    public function __construct($db) {
        $this->conn = $db;
    }

    // Generate comprehensive financial report
    public function generateFinancialReport($start_date, $end_date) {
        include_once 'Collection.php';
        include_once 'Disbursement.php';
        include_once 'Transaction.php';

        $collection = new Collection($this->conn);
        $disbursement = new Disbursement($this->conn);
        $transaction = new Transaction($this->conn);

        // Get data within date range
        $collections_data = $collection->getByDateRange($start_date, $end_date);
        $disbursements_data = $disbursement->getByDateRange($start_date, $end_date);
        $transactions_data = $transaction->getByDateRange($start_date, $end_date);

        // Calculate totals
        $total_collections = 0;
        $collections_list = array();
        while ($row = $collections_data->fetch(PDO::FETCH_ASSOC)) {
            $total_collections += floatval($row['amount']);
            $collections_list[] = $row;
        }

        $total_disbursements = 0;
        $disbursements_list = array();
        while ($row = $disbursements_data->fetch(PDO::FETCH_ASSOC)) {
            $total_disbursements += floatval($row['amount']);
            $disbursements_list[] = $row;
        }

        $transactions_list = array();
        while ($row = $transactions_data->fetch(PDO::FETCH_ASSOC)) {
            $transactions_list[] = $row;
        }

        $net_balance = $total_collections - $total_disbursements;

        // Prepare report data
        $report_data = array(
            'report_period' => array(
                'start_date' => $start_date,
                'end_date' => $end_date,
                'generated_date' => date('Y-m-d H:i:s')
            ),
            'summary' => array(
                'total_collections' => $total_collections,
                'total_disbursements' => $total_disbursements,
                'net_balance' => $net_balance,
                'collection_count' => count($collections_list),
                'disbursement_count' => count($disbursements_list)
            ),
            'collections' => $collections_list,
            'disbursements' => $disbursements_list,
            'transactions' => $transactions_list
        );

        return $report_data;
    }

    // Generate collections-only report
    public function generateCollectionsReport($start_date, $end_date) {
        include_once 'Collection.php';
        $collection = new Collection($this->conn);

        $collections_data = $collection->getByDateRange($start_date, $end_date);

        $total_collections = 0;
        $collections_list = array();
        while ($row = $collections_data->fetch(PDO::FETCH_ASSOC)) {
            $total_collections += floatval($row['amount']);
            $collections_list[] = $row;
        }

        $report_data = array(
            'report_type' => 'collections',
            'report_period' => array(
                'start_date' => $start_date,
                'end_date' => $end_date,
                'generated_date' => date('Y-m-d H:i:s')
            ),
            'summary' => array(
                'total_collections' => $total_collections,
                'collection_count' => count($collections_list)
            ),
            'collections' => $collections_list
        );

        return $report_data;
    }

    // Generate disbursements-only report
    public function generateDisbursementsReport($start_date, $end_date) {
        include_once 'Disbursement.php';
        $disbursement = new Disbursement($this->conn);

        $disbursements_data = $disbursement->getByDateRange($start_date, $end_date);

        $total_disbursements = 0;
        $disbursements_list = array();
        while ($row = $disbursements_data->fetch(PDO::FETCH_ASSOC)) {
            $total_disbursements += floatval($row['amount']);
            $disbursements_list[] = $row;
        }

        $report_data = array(
            'report_type' => 'disbursements',
            'report_period' => array(
                'start_date' => $start_date,
                'end_date' => $end_date,
                'generated_date' => date('Y-m-d H:i:s')
            ),
            'summary' => array(
                'total_disbursements' => $total_disbursements,
                'disbursement_count' => count($disbursements_list)
            ),
            'disbursements' => $disbursements_list
        );

        return $report_data;
    }

    // Generate transaction history report
    public function generateTransactionHistory($start_date, $end_date) {
        include_once 'Transaction.php';
        $transaction = new Transaction($this->conn);

        $transactions_data = $transaction->getByDateRange($start_date, $end_date);

        $transactions_list = array();
        $collection_total = 0;
        $disbursement_total = 0;

        while ($row = $transactions_data->fetch(PDO::FETCH_ASSOC)) {
            $transactions_list[] = $row;
            if ($row['type'] === 'Collection') {
                $collection_total += floatval($row['amount']);
            } else {
                $disbursement_total += floatval($row['amount']);
            }
        }

        $report_data = array(
            'report_type' => 'transaction_history',
            'report_period' => array(
                'start_date' => $start_date,
                'end_date' => $end_date,
                'generated_date' => date('Y-m-d H:i:s')
            ),
            'summary' => array(
                'total_collections' => $collection_total,
                'total_disbursements' => $disbursement_total,
                'net_balance' => $collection_total - $disbursement_total,
                'transaction_count' => count($transactions_list)
            ),
            'transactions' => $transactions_list
        );

        return $report_data;
    }

    // Generate monthly summary report
    public function generateMonthlySummary($year, $month) {
        $start_date = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01';
        $end_date = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . date('t', strtotime($start_date));

        return $this->generateFinancialReport($start_date, $end_date);
    }
}
?>