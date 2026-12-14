<?php

declare(strict_types=1);

/**
 * Every operation of the Yengeç Developer API 2.0.0 document, called through
 * the client: [method, path template as in the document, call].
 *
 * Ids used: product "P1", order "O1", customer 5, integration 9, tag 3,
 * warehouse 4, category 6. OPERATIONS is also what DocumentCoverageTest
 * compares with the OpenAPI document.
 */
const OPERATIONS = [
    // Ürün
    'listProducts' => ['GET', '/v1.0/company/{companyId}/product'],
    'createProduct' => ['POST', '/v2.0/company/{companyId}/product'],
    'bulkUpdateProducts' => ['PUT', '/v2.0/company/{companyId}/product'],
    'bulkDeleteProducts' => ['DELETE', '/v2.0/company/{companyId}/product'],
    'getProductStatusCounts' => ['GET', '/v2.0/company/{companyId}/product/status'],
    'bulkRestoreProducts' => ['POST', '/v2.0/company/{companyId}/product/restore'],
    'getProduct' => ['GET', '/v2.0/company/{companyId}/product/{productId}'],
    'updateProduct' => ['PUT', '/v2.0/company/{companyId}/product/{productId}'],
    'getProductImages' => ['GET', '/v2.0/company/{companyId}/product/{productId}/image'],
    'updateProductImages' => ['PUT', '/v2.0/company/{companyId}/product/{productId}/image'],
    'listStockEvents' => ['GET', '/v2.0/company/{companyId}/product/{productId}/stock'],
    'createStockEvent' => ['POST', '/v2.0/company/{companyId}/product/{productId}/stock'],
    // Sipariş
    'listOrders' => ['GET', '/v2.0/company/{companyId}/orders'],
    'createOrder' => ['POST', '/v2.0/company/{companyId}/orders'],
    'bulkUpdateOrders' => ['PUT', '/v2.0/company/{companyId}/orders'],
    'getOrder' => ['GET', '/v2.0/company/{companyId}/orders/{orderId}'],
    'updateOrder' => ['PUT', '/v2.0/company/{companyId}/orders/{orderId}'],
    'patchOrder' => ['PATCH', '/v2.0/company/{companyId}/orders/{orderId}'],
    'deleteOrder' => ['DELETE', '/v2.0/company/{companyId}/orders/{orderId}'],
    'cancelOrder' => ['DELETE', '/v2.0/company/{companyId}/orders/{orderId}/cancel'],
    'pullOrder' => ['GET', '/v2.0/company/{companyId}/orders/{orderId}/pull'],
    'pushOrders' => ['POST', '/v2.0/company/{companyId}/orders/push'],
    'generateEInvoice' => ['POST', '/v2.0/company/{companyId}/orders/e-invoice'],
    'createOrderCargo' => ['POST', '/v2.0/company/{companyId}/cargo'],
    'cancelOrderCargo' => ['POST', '/v2.0/company/{companyId}/cargo/cancel'],
    // Sipariş Kargo
    'sendInvoiceToStore' => ['POST', '/v2.0/company/{companyId}/integration/{integrationId}/order/{orderId}/send-invoice-to-store'],
    'bulkSendInvoicesToStore' => ['POST', '/v2.0/company/{companyId}/integration/{integrationId}/order/send-invoice-to-store'],
    // Müşteri
    'listCustomers' => ['GET', '/v2.0/company/{companyId}/customers'],
    'createCustomer' => ['POST', '/v2.0/company/{companyId}/customers'],
    'tagCustomers' => ['PUT', '/v2.0/company/{companyId}/customers'],
    'getCustomer' => ['GET', '/v2.0/company/{companyId}/customers/{customerId}'],
    'updateCustomer' => ['PUT', '/v2.0/company/{companyId}/customers/{customerId}'],
    'patchCustomer' => ['PATCH', '/v2.0/company/{companyId}/customers/{customerId}'],
    'deleteCustomer' => ['DELETE', '/v2.0/company/{companyId}/customers/{customerId}'],
    'createPayment' => ['POST', '/v2.0/company/{companyId}/customer/{customerId}/payment'],
    'listPayments' => ['GET', '/v2.0/company/{companyId}/customer/{customerId}/payments'],
    // Rapor
    'expenseAmount' => ['GET', '/v2.0/company/{companyId}/reports/expense-amount'],
    'incomeAmount' => ['GET', '/v2.0/company/{companyId}/reports/income-amount'],
    'saleCount' => ['GET', '/v2.0/company/{companyId}/reports/sale-count'],
    'income' => ['GET', '/v2.0/company/{companyId}/reports/income'],
    'expense' => ['GET', '/v2.0/company/{companyId}/reports/expense'],
    'productReport' => ['GET', '/v2.0/company/{companyId}/reports/product'],
    'integrationProductReport' => ['GET', '/v2.0/company/{companyId}/reports/integration-product'],
    'integrationReport' => ['GET', '/v2.0/company/{companyId}/reports/integration'],
    'productCategoryReport' => ['GET', '/v2.0/company/{companyId}/reports/product-category'],
    'integrationProductCategoryReport' => ['GET', '/v2.0/company/{companyId}/reports/integration-product-category'],
    // Etiket
    'listTags' => ['GET', '/v2.0/company/{companyId}/tags'],
    'createTag' => ['POST', '/v2.0/company/{companyId}/tag'],
    'getTag' => ['GET', '/v2.0/company/{companyId}/tag/{tagId}'],
    'updateTag' => ['PUT', '/v2.0/company/{companyId}/tag/{tagId}'],
    'deleteTag' => ['DELETE', '/v2.0/company/{companyId}/tag/{tagId}'],
    // Depo
    'listWarehouses' => ['GET', '/v2.0/company/{companyId}/warehouse'],
    'createWarehouse' => ['POST', '/v2.0/company/{companyId}/warehouse'],
    'getWarehouse' => ['GET', '/v2.0/company/{companyId}/warehouse/{warehouseId}'],
    'updateWarehouse' => ['PUT', '/v2.0/company/{companyId}/warehouse/{warehouseId}'],
    // Ürün Kategorisi
    'listCategories' => ['GET', '/v2.0/company/{companyId}/product-category'],
    'createCategory' => ['POST', '/v2.0/company/{companyId}/product-category'],
    'bulkDeleteCategories' => ['DELETE', '/v2.0/company/{companyId}/product-category'],
    'getCategory' => ['GET', '/v2.0/company/{companyId}/product-category/{categoryId}'],
    'updateCategory' => ['PUT', '/v2.0/company/{companyId}/product-category/{categoryId}'],
    'deleteCategory' => ['DELETE', '/v2.0/company/{companyId}/product-category/{categoryId}'],
];
