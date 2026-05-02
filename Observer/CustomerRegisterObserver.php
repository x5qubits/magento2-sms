<?php
declare(strict_types=1);

namespace RCSZilla\Sms\Observer;

use Magento\Customer\Model\Customer;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use RCSZilla\Sms\Helper\Data;

class CustomerRegisterObserver implements ObserverInterface
{
    private Data $helper;

    public function __construct(Data $helper)
    {
        $this->helper = $helper;
    }

    public function execute(Observer $observer): void
    {
        /** @var Customer $customer */
        $customer = $observer->getData('customer');
        if (!$customer) {
            return;
        }

        $storeId = (int)$customer->getStoreId();
        if (!$this->helper->isEnabled($storeId)) {
            return;
        }

        $active = $this->helper->getConfig('rcszilla_sms/newcustomer/active', $storeId);
        if ($active !== '1') {
            return;
        }

        // Get phone from default billing address
        $addressId = $customer->getDefaultBilling();
        $phone = '';
        if ($addressId) {
            $address = $customer->getAddressById($addressId);
            $phone   = $address ? (string)$address->getTelephone() : '';
        }
        if (!$phone) {
            return;
        }

        $tpl = $this->helper->getConfig('rcszilla_sms/newcustomer/message', $storeId)
            ?: 'Welcome to {store_name}, {first_name}! Thank you for registering. Start shopping: {store_url}';
        $msg = $this->helper->applyCustomerVars($tpl, $customer);
        $this->helper->sendSms($phone, $msg, $storeId);
    }
}
