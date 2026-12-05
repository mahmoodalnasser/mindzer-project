<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Model\Total;

use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Total\AbstractTotal;

class SalesGiftWrap extends AbstractTotal
{
    private const FIELDS = ['mindzer_giftwrap_amount', 'base_mindzer_giftwrap_amount'];

    public function collect(Invoice|Creditmemo $document): self
    {
        $order = $document->getOrder();
        $wrappedQty = 0.0;
        foreach ($order->getAllVisibleItems() as $item) {
            if ($item->getData('mindzer_gift_wrap')) {
                $wrappedQty += (float) $item->getQtyOrdered();
            }
        }
        if ($wrappedQty <= 0) {
            return $this;
        }

        $totals = [0.0, 0.0];
        // Use cumulative rounded shares so that split invoices distribute every cent.
        $offset = 0.0;
        foreach ($order->getAllVisibleItems() as $orderItem) {
            if (!$orderItem->getData('mindzer_gift_wrap')) {
                continue;
            }
            foreach ($document->getAllItems() as $line) {
                if ($line->getOrderItemId() != $orderItem->getId() || $line->getQty() <= 0) {
                    continue;
                }
                foreach (self::FIELDS as $index => $field) {
                    if ($document instanceof Invoice) {
                        $unit = (float) $order->getData($field) / $wrappedQty;
                        $start = $offset + (float) $orderItem->getQtyInvoiced();
                        $amount = round(($start + $line->getQty()) * $unit, 2) - round($start * $unit, 2);
                    } else {
                        $amount = $this->refundAmount($document, $line, $field);
                    }
                    $line->setData($field, $amount);
                    $totals[$index] += $amount;
                }
            }
            $offset += (float) $orderItem->getQtyOrdered();
        }

        $document->setGrandTotal($document->getGrandTotal() + $totals[0]);
        $document->setBaseGrandTotal($document->getBaseGrandTotal() + $totals[1]);
        return $this;
    }

    private function refundAmount(Creditmemo $memo, Creditmemo\Item $line, string $field): float
    {
        $order = $memo->getOrder();
        $invoice = $memo->getInvoice();
        $invoices = $order->getInvoiceCollection();
        $refunds = $order->getCreditmemosCollection();
        $itemId = (int) $line->getOrderItemId();
        [$charged, $units] = $this->lineTotals($invoices, $itemId, $field);
        [$refunded, $returned] = $this->lineTotals($refunds, $itemId, $field);
        $remaining = max(0.0, $charged - $refunded);
        $units -= $returned;
        if ($invoice) {
            [$charged, $invoiceUnits] = $this->lineTotals([$invoice], $itemId, $field);
            $linkedRefunds = $refunds->getItemsByColumnValue('invoice_id', $invoice->getId());
            [$refunded, $returned] = $this->lineTotals($linkedRefunds, $itemId, $field);
            $remaining = min($remaining, max(0.0, $charged - $refunded));
            $units = min($units, $invoiceUnits - $returned);
        }
        return $units > 0 ? round($remaining * min(1.0, $line->getQty() / $units), 2) : 0.0;
    }

    /** @return array{float, float} Charged or refunded amount and quantity for one order line. */
    private function lineTotals(iterable $documents, int $itemId, string $field): array
    {
        $amount = 0.0;
        $units = 0.0;
        foreach ($documents as $document) {
            if ((int) $document->getState() === $document::STATE_CANCELED) {
                continue;
            }
            foreach ($document->getAllItems() as $item) {
                if ((int) $item->getOrderItemId() === $itemId) {
                    $amount += (float) $item->getData($field);
                    $units += (float) $item->getQty();
                }
            }
        }
        return [$amount, $units];
    }
}
