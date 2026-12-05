<?php
declare(strict_types=1);

use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\State;
use Magento\Framework\DB\Transaction;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\Sales\Model\Service\CreditmemoService;
use Magento\Sales\Model\Service\InvoiceService;

if (PHP_SAPI !== 'cli' || $argc !== 4) {
    fwrite(STDERR, "Supply three fresh Fusion Backpack order numbers: wrapped, plain, two wrapped.\n");
    exit(2);
}
require getcwd() . '/app/bootstrap.php';
$om = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$om->get(State::class)->setAreaCode('adminhtml');
$db = $om->get(ResourceConnection::class)->getConnection('sales');
$load = fn (string $id) => $om->create(Order::class)->loadByIncrementId($id);

function checkAmount(float $actual, float $expected): void
{
    if (abs($actual - $expected) > 0.0001) {
        throw new RuntimeException("Expected $expected, got $actual");
    }
}

// Exercise the real invoice and offline refund services. Roll back test documents and quantities.
$db->beginTransaction();
try {
    foreach ([[$argv[1], 1, 10], [$argv[2], 1, 0], [$argv[3], 2, 10]] as [$id, $quantity, $fee]) {
        $order = $load($id);
        $items = $order->getAllVisibleItems();
        if (count($items) !== 1 || $items[0]->getSku() !== '24-MB02'
            || $order->getPayment()->getMethod() !== 'checkmo' || $order->hasInvoices()
            || (int) $items[0]->getQtyOrdered() !== $quantity
        ) {
            throw new RuntimeException("Unexpected test fixture $id");
        }
        checkAmount((float) $order->getData('mindzer_giftwrap_amount'), $fee * $quantity);
        checkAmount((float) $order->getGrandTotal(), (59 + $fee) * $quantity + 5);
        $itemId = $items[0]->getId();
        $invoiceIds = [];
        for ($unit = 0; $unit < $quantity; $unit++) {
            $order = $load($id);
            $invoice = $om->get(InvoiceService::class)->prepareInvoice($order, [$itemId => 1]);
            $expected = 59 + $fee + ($unit === 0 ? 5 : 0);
            checkAmount((float) $invoice->getGrandTotal(), $expected);
            checkAmount((float) $invoice->getBaseGrandTotal(), $expected);
            $invoice->setRequestedCaptureCase(Order\Invoice::CAPTURE_OFFLINE)->register();
            $om->create(Transaction::class)->addObject($invoice)->addObject($order)->save();
            $invoiceIds[] = $invoice->getId();
        }
        foreach ($invoiceIds as $invoiceId) {
            $order = $load($id);
            $invoice = $order->getInvoiceCollection()->getItemById($invoiceId);
            $invoice->setOrder($order);
            $memo = $om->get(CreditmemoFactory::class)->createByInvoice($invoice);
            checkAmount((float) $memo->getGrandTotal(), (float) $invoice->getGrandTotal());
            checkAmount((float) $memo->getBaseGrandTotal(), (float) $invoice->getBaseGrandTotal());
            $om->get(CreditmemoService::class)->refund($memo, true);
        }
        $order = $load($id);
        checkAmount((float) $order->getTotalRefunded(), (float) $order->getGrandTotal());
        echo "$id: order, invoices and refunds reconcile to {$order->getGrandTotal()}\n";
    }
} finally {
    $db->rollBack();
}
