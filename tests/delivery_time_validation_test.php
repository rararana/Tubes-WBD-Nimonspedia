<?php
// Test script for delivery time validation
require_once __DIR__ . '/../src/models/Order.php';
require_once __DIR__ . '/../src/config/database.php';

// Test data
$orderId = 1; // Assume this order exists and is approved
$sellerId = 1; // Assume this seller owns the store
$testCases = [
    // Test case 1: Past time (should fail)
    [
        'name' => 'Past time',
        'deliveryTime' => date('Y-m-d H:i:s', strtotime('-1 hour')),
        'expectedResult' => false
    ],
    // Test case 2: 1 minute from now (should fail)
    [
        'name' => '1 minute from now',
        'deliveryTime' => date('Y-m-d H:i:s', strtotime('+1 minute')),
        'expectedResult' => false
    ],
    // Test case 3: 2 minutes from now (should pass)
    [
        'name' => '2 minutes from now',
        'deliveryTime' => date('Y-m-d H:i:s', strtotime('+2 minutes')),
        'expectedResult' => true
    ],
    // Test case 4: 1 hour from now (should pass)
    [
        'name' => '1 hour from now',
        'deliveryTime' => date('Y-m-d H:i:s', strtotime('+1 hour')),
        'expectedResult' => true
    ],
    // Test case 5: Same day, later time (should pass if > 2 minutes)
    [
        'name' => 'Same day, 30 minutes from now',
        'deliveryTime' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
        'expectedResult' => true
    ]
];

echo "=== Delivery Time Validation Test ===\n\n";

$orderModel = new Order();

foreach ($testCases as $i => $testCase) {
    echo "Test " . ($i + 1) . ": " . $testCase['name'] . "\n";
    echo "Delivery Time: " . $testCase['deliveryTime'] . "\n";
    
    $result = $orderModel->setDeliveryTime($orderId, $sellerId, $testCase['deliveryTime']);
    
    $passed = ($result['success'] === $testCase['expectedResult']);
    echo "Expected: " . ($testCase['expectedResult'] ? 'SUCCESS' : 'FAIL') . "\n";
    echo "Actual: " . ($result['success'] ? 'SUCCESS' : 'FAIL') . "\n";
    echo "Message: " . $result['message'] . "\n";
    echo "Result: " . ($passed ? "✅ PASS" : "❌ FAIL") . "\n";
    echo "---\n\n";
}

echo "=== JavaScript Validation Test (Frontend) ===\n\n";

// JavaScript code to test frontend validation
$jsTest = "
// Test the frontend validation logic
function testFrontendValidation() {
    const testCases = [
        {
            name: 'Past time',
            time: new Date(Date.now() - 3600000), // 1 hour ago
            expected: false
        },
        {
            name: '1 minute from now',
            time: new Date(Date.now() + 60000), // 1 minute
            expected: false
        },
        {
            name: '2 minutes from now',
            time: new Date(Date.now() + 120000), // 2 minutes
            expected: true
        },
        {
            name: '1 hour from now',
            time: new Date(Date.now() + 3600000), // 1 hour
            expected: true
        }
    ];
    
    testCases.forEach((testCase, i) => {
        const minTime = new Date();
        minTime.setMinutes(minTime.getMinutes() + 2);
        
        const isValid = testCase.time >= minTime;
        const passed = isValid === testCase.expected;
        
        console.log(`Test ${i + 1}: ${testCase.name}`);
        console.log(`Time: ${testCase.time.toISOString()}`);
        console.log(`Expected: ${testCase.expected ? 'VALID' : 'INVALID'}`);
        console.log(`Actual: ${isValid ? 'VALID' : 'INVALID'}`);
        console.log(`Result: ${passed ? '✅ PASS' : '❌ FAIL'}`);
        console.log('---');
    });
}

testFrontendValidation();
";

echo "JavaScript test code:\n";
echo $jsTest;
?>