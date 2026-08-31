<?php
// ai_helpers.php - Smart features for StockManager
// these functions help with inventory predictions and suggestions
// NOT using any external libraries - just pure PHP math

/**
 * Demand forecasting using weighted moving average
 * predicts how much stock will be needed next month
 * idea from this article: https://www.investopedia.com/terms/w/weightedmovingaverage.asp
 */
function forecastDemand($monthly_sales, $months_ahead = 1) {
    if (empty($monthly_sales) || count($monthly_sales) < 2) {
        return 0; // not enough data
    }
    
    $n = count($monthly_sales);
    $weights = [];
    $total_weight = 0;
    
    // recent months get higher weight
    for ($i = 0; $i < $n; $i++) {
        $weights[$i] = ($i + 1);
        $total_weight += ($i + 1);
    }
    
    $forecast = 0;
    for ($i = 0; $i < $n; $i++) {
        $forecast += $monthly_sales[$i] * ($weights[$i] / $total_weight);
    }
    
    return max(0, ceil($forecast * $months_ahead));
}

/**
 * Identify dead stock - products that haven't moved in X days
 * dead stock = capital locked up in unsold inventory
 */
function identifyDeadStock($conn, $days_threshold = 90) {
    $result = $conn->query("
        SELECT * FROM (
            SELECT p.*, c.name as category_name,
                   COALESCE(last_movement.latest, p.created_at) as last_activity,
                   EXTRACT(EPOCH FROM (NOW() - COALESCE(last_movement.latest, p.created_at)))/86400 as days_inactive,
                   (p.selling_price * p.quantity) as locked_capital
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN (
                SELECT product_id, MAX(created_at) as latest 
                FROM stock_movements 
                GROUP BY product_id
            ) last_movement ON p.id = last_movement.product_id
            WHERE p.quantity > 0
        ) sub
        WHERE days_inactive > $days_threshold
        ORDER BY days_inactive DESC
    ");
    
    if (!$result) return [];
    return $result->fetch_all(PDO::FETCH_ASSOC);
}

/**
 * Smart reorder suggestion
 * suggests reorder quantity based on sales velocity and lead time
 */
function suggestReorder($conn, $lead_time_days = 7) {
    // get products with their recent sales data
    $products = $conn->query("
        SELECT p.*, c.name as category_name,
               (SELECT COALESCE(SUM(quantity), 0) FROM stock_movements 
                WHERE product_id = p.id AND type = 'out' 
                AND created_at >= NOW() - INTERVAL '30 days') as monthly_sales,
               (SELECT COALESCE(SUM(quantity), 0) FROM stock_movements 
                WHERE product_id = p.id AND type = 'out' 
                AND created_at >= NOW() - INTERVAL '7 days') as weekly_sales
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.name
    ");
    
    if (!$products) return [];
    
    $suggestions = [];
    while ($product = $products->fetch_assoc()) {
        $monthly_sales = $product['monthly_sales'] ?? 0;
        $weekly_sales = $product['weekly_sales'] ?? 0;
        $current_stock = $product['quantity'];
        $min_stock = $product['min_stock'];
        
        // daily run rate
        $daily_rate = $monthly_sales / 30;
        
        // days until stockout
        $days_until_stockout = $daily_rate > 0 ? floor($current_stock / $daily_rate) : 999;
        
        // recommended reorder quantity (2 weeks worth of stock + safety stock)
        $reorder_qty = max(0, ceil(($daily_rate * 30) - $current_stock + ($daily_rate * 7)));
        
        // urgency level
        if ($days_until_stockout <= 3) {
            $urgency = 'critical';
        } elseif ($days_until_stockout <= 7) {
            $urgency = 'high';
        } elseif ($current_stock <= $min_stock) {
            $urgency = 'medium';
        } else {
            $urgency = 'low';
        }
        
        $suggestions[] = [
            'product' => $product,
            'daily_rate' => round($daily_rate, 2),
            'days_until_stockout' => $days_until_stockout,
            'reorder_qty' => $reorder_qty,
            'urgency' => $urgency
        ];
    }
    
    // sort by urgency
    $urgency_order = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
    usort($suggestions, function($a, $b) use ($urgency_order) {
        return $urgency_order[$a['urgency']] - $urgency_order[$b['urgency']];
    });
    
    return $suggestions;
}

/**
 * Calculate inventory health score (0-100)
 * based on stock levels, turnover, and dead stock
 */
function calculateHealthScore($conn) {
    $total_products = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
    if ($total_products == 0) return 0;
    
    // products with good stock levels (between min and 3x min)
    $good_stock = $conn->query("
        SELECT COUNT(*) as c FROM products 
        WHERE quantity > min_stock AND quantity < (min_stock * 3)
    ")->fetch_assoc()['c'];
    
    // low stock products
    $low_stock = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity <= min_stock")->fetch_assoc()['c'];
    
    // overstocked products (more than 5x min stock)
    $overstocked = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity > (min_stock * 5)")->fetch_assoc()['c'];
    
    // dead stock count
    $dead_stock = count(identifyDeadStock($conn, 90));
    
    // score calculation
    $score = 100;
    $score -= ($low_stock / $total_products) * 30; // penalty for low stock
    $score -= ($overstocked / $total_products) * 15; // penalty for overstocking
    $score -= ($dead_stock / $total_products) * 25; // penalty for dead stock
    $score += ($good_stock / $total_products) * 10; // bonus for healthy stock
    
    return max(0, min(100, round($score)));
}

/**
 * Category performance analysis
 */
function categoryPerformance($conn) {
    $result = $conn->query("
        SELECT c.name as category,
               COUNT(p.id) as product_count,
               COALESCE(SUM(p.quantity), 0) as total_units,
               COALESCE(SUM(p.selling_price * p.quantity), 0) as stock_value,
               COALESCE(AVG(p.selling_price), 0) as avg_price
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id, c.name
        ORDER BY stock_value DESC
    ");
    
    if (!$result) return [];
    return $result->fetch_all(PDO::FETCH_ASSOC);
}

/**
 * Simple ABC analysis - classify products by value contribution
 * A = top 80% value, B = next 15%, C = remaining 5%
 */
function abcAnalysis($conn) {
    $products = $conn->query("
        SELECT p.name, p.sku, (p.selling_price * p.quantity) as stock_value
        FROM products p
        ORDER BY stock_value DESC
    ");
    
    if (!$products) return [];
    $products = $products->fetch_all(PDO::FETCH_ASSOC);
    
    $total_value = array_sum(array_column($products, 'stock_value'));
    if ($total_value == 0) return [];
    
    $cumulative = 0;
    $classified = [];
    
    foreach ($products as $product) {
        $cumulative += $product['stock_value'];
        $pct = ($cumulative / $total_value) * 100;
        
        if ($pct <= 80) {
            $class = 'A'; // high value - keep close eye
        } elseif ($pct <= 95) {
            $class = 'B'; // medium value
        } else {
            $class = 'C'; // low value
        }
        
        $classified[] = [
            'name' => $product['name'],
            'sku' => $product['sku'],
            'value' => $product['stock_value'],
            'class' => $class,
            'pct_of_total' => round(($product['stock_value'] / $total_value) * 100, 2)
        ];
    }
    
    return $classified;
}
?>
