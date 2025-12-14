<?php
/* ============================================
   FILE: config/helpers.php
   Helper functions to replace database views
   ============================================ */

// Get loan details with calculated fields
function getLoanDetails($conn, $loan_id = null, $user_id = null, $status = null, $order = 'applied_at DESC') {
    $where = [];
    $params = [];
    $types = '';
    
    if ($loan_id !== null) {
        $where[] = "l.id = ?";
        $params[] = $loan_id;
        $types .= 'i';
    }
    
    if ($user_id !== null) {
        $where[] = "l.user_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }
    
    if ($status !== null) {
        $where[] = "l.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "
        SELECT 
            l.id,
            l.user_id,
            u.firstname,
            u.lastname,
            u.email,
            lt.type_name as loan_type,
            lt.interest_rate,
            lt.penalty_rate,
            l.loan_amount,
            l.tenor,
            ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
            ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
            ROUND(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
                2
            ) as remaining_balance,
            l.due_date,
            l.status,
            l.applied_at
        FROM loans l
        JOIN loan_types lt ON l.loan_type_id = lt.id
        JOIN users u ON l.user_id = u.id
        $whereClause
        ORDER BY $order
    ";
    
    if (count($params) > 0) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result();
    } else {
        return $conn->query($sql);
    }
}

// Get single loan details
function getSingleLoanDetails($conn, $loan_id, $user_id = null) {
    $result = getLoanDetails($conn, $loan_id, $user_id);
    return $result ? $result->fetch_assoc() : null;
}

// Get admin statistics
function getAdminStatistics($conn) {
    $sql = "
        SELECT 
            COUNT(DISTINCT l.id) as total_loans,
            COUNT(DISTINCT l.user_id) as total_borrowers,
            COALESCE(SUM(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))), 0) as total_payable,
            COALESCE(SUM(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)
            ), 0) as total_outstanding,
            COALESCE(SUM((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id)), 0) as total_collected
        FROM loans l
        JOIN loan_types lt ON l.loan_type_id = lt.id
    ";
    
    $result = $conn->query($sql);
    return $result ? $result->fetch_assoc() : [
        'total_loans' => 0,
        'total_borrowers' => 0,
        'total_payable' => 0,
        'total_outstanding' => 0,
        'total_collected' => 0
    ];
}

// Get borrower summary
function getBorrowerSummary($conn, $user_id) {
    $sql = "
        SELECT 
            l.user_id,
            COUNT(l.id) as total_loans,
            SUM(l.loan_amount) as total_borrowed,
            SUM(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)
            ) as total_balance,
            SUM(COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)) as total_paid
        FROM loans l
        JOIN loan_types lt ON l.loan_type_id = lt.id
        WHERE l.user_id = ?
        GROUP BY l.user_id
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return [
        'total_loans' => 0,
        'total_borrowed' => 0,
        'total_balance' => 0,
        'total_paid' => 0
    ];
}

// Get payment details with loan info
function getPaymentDetails($conn, $payment_id = null, $loan_id = null, $order = 'p.paid_at DESC') {
    $where = [];
    $params = [];
    $types = '';
    
    if ($payment_id !== null) {
        $where[] = "p.id = ?";
        $params[] = $payment_id;
        $types .= 'i';
    }
    
    if ($loan_id !== null) {
        $where[] = "p.loan_id = ?";
        $params[] = $loan_id;
        $types .= 'i';
    }
    
    $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "
        SELECT 
            p.*,
            l.user_id,
            l.loan_amount,
            l.tenor,
            lt.type_name as loan_type,
            lt.interest_rate,
            lt.penalty_rate,
            u.firstname,
            u.lastname,
            u.email,
            ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
            ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
            l.due_date,
            l.status
        FROM payments p
        JOIN loans l ON p.loan_id = l.id
        JOIN loan_types lt ON l.loan_type_id = lt.id
        JOIN users u ON l.user_id = u.id
        $whereClause
        ORDER BY $order
    ";
    
    if (count($params) > 0) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result();
    } else {
        return $conn->query($sql);
    }
}

// Search loans
function searchLoans($conn, $search_term, $user_id = null) {
    $where = [];
    $params = [];
    $types = '';
    
    if ($user_id !== null) {
        $where[] = "l.user_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }
    
    if (ctype_digit($search_term)) {
        // Search by ID
        $where[] = "(l.id = ? OR u.firstname LIKE ? OR u.lastname LIKE ?)";
        $params[] = intval($search_term);
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $types .= 'iss';
    } else {
        // Search by name or loan type
        $where[] = "(u.firstname LIKE ? OR u.lastname LIKE ? OR lt.type_name LIKE ?)";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $types .= 'sss';
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $where);
    
    $sql = "
        SELECT 
            l.id,
            l.user_id,
            u.firstname,
            u.lastname,
            u.email,
            lt.type_name as loan_type,
            lt.interest_rate,
            lt.penalty_rate,
            l.loan_amount,
            l.tenor,
            ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
            ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
            ROUND(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
                2
            ) as remaining_balance,
            l.due_date,
            l.status,
            l.applied_at
        FROM loans l
        JOIN loan_types lt ON l.loan_type_id = lt.id
        JOIN users u ON l.user_id = u.id
        $whereClause
        ORDER BY l.applied_at DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result();
}
?>