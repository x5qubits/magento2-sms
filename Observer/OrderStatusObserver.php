<?php
declare(strict_types=1);

namespace RCSZilla\Sms\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Status\History;
use RCSZilla\Sms\Helper\Data;

class OrderStatusObserver implements ObserverInterface
{
    private Data $helper;

    public function __construct(Data $helper)
    {
        $this->helper = $helper;
    }

    public function execute(Observer $observer): void
    {
        /** @var History $history */
        $history = $observer->getData('data_object');
        if (!$history) {
            return;
        }

        /** @var Order $order */
        $order = $history->getOrder();
        if (!$order) {
            return;
        }

        $storeId = (int) $order->getStoreId();
        if (!$this->helper->isEnabled($storeId)) {
            return;
        }

        $statusKey = (string) $order->getStatus();
        $active = $this->helper->getOrderStatusConfig($statusKey, 'active', $storeId);
        $statusName = $order->getStatusLabel() ?? $statusKey;

        // Customer notification
        if ($active === '1') {
            $billingAddress = $order->getBillingAddress();
            $phone = $billingAddress ? (string) $billingAddress->getTelephone() : '';
            if ($phone) {
                $tpl = $this->helper->getOrderStatusConfig($statusKey, 'message', $storeId)
                    ?: 'Hi {first_name}, your order #{order_id} status is now {order_status}. Total: {order_total}. {store_name}';
                $msg = $this->helper->applyOrderVars($tpl, $order, (string) $statusName);
                $this->helper->sendSms($phone, $msg, $storeId);
            }
        }

        // Admin alert on new orders (pending status)
        if ($statusKey === 'pending') {
            $adminOrderActive = $this->helper->getConfig('rcszilla_sms/admin/order_active', $storeId);
            if ($adminOrderActive === '1') {
                $adminPhone = $this->helper->getConfig('rcszilla_sms/admin/phone', $storeId) ?? '';
                if ($adminPhone) {
                    $tpl = $this->helper->getConfig('rcszilla_sms/admin/order_message', $storeId)
                        ?: 'New order #{order_id} placed by {first_name} {last_name}. Total: {order_total}.';
                    $msg = $this->helper->applyOrderVars($tpl, $order, (string) $statusName);
                    $this->helper->sendSms($adminPhone, $msg, $storeId);
                }
            }
        }
    }
}
