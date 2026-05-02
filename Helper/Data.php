<?php
declare(strict_types=1);

namespace RCSZilla\Sms\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

class Data extends AbstractHelper
{
    const API_ENDPOINT = 'https://api.rcszilla.com/?endpoint=queue_sms';

    const XML_PATH_API_TOKEN = 'rcszilla_sms/general/api_token';
    const XML_PATH_CHANNEL = 'rcszilla_sms/general/channel';
    const XML_PATH_STATUS = 'rcszilla_sms/general/status';
    const XML_PATH_NEWCUSTOMER_ACTIVE = 'rcszilla_sms/newcustomer/active';
    const XML_PATH_NEWCUSTOMER_MESSAGE = 'rcszilla_sms/newcustomer/message';
    const XML_PATH_ADMIN_PHONE = 'rcszilla_sms/admin/phone';
    const XML_PATH_ADMIN_ORDER_ACTIVE = 'rcszilla_sms/admin/order_active';
    const XML_PATH_ADMIN_ORDER_MESSAGE = 'rcszilla_sms/admin/order_message';

    private LoggerInterface $logger;

    public function __construct(Context $context, LoggerInterface $logger)
    {
        parent::__construct($context);
        $this->logger = $logger;
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->getConfig(self::XML_PATH_STATUS, $storeId) === '1'
            && $this->getConfig(self::XML_PATH_API_TOKEN, $storeId) !== '';
    }

    public function getApiToken(?int $storeId = null): string
    {
        return (string) $this->getConfig(self::XML_PATH_API_TOKEN, $storeId);
    }

    public function getChannel(?int $storeId = null): string
    {
        $channel = (string) $this->getConfig(self::XML_PATH_CHANNEL, $storeId);

        return in_array($channel, ['sms', 'whatsapp'], true) ? $channel : 'sms';
    }

    public function getOrderStatusConfig(string $statusKey, string $field, ?int $storeId = null): string
    {
        return (string) $this->getConfig('rcszilla_sms/order_status/' . $statusKey . '_' . $field, $storeId);
    }

    public function getConfig(string $path, ?int $storeId = null): ?string
    {
        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function sendSms(string $phone, string $message, ?int $storeId = null): bool
    {
        $token = $this->getApiToken($storeId);
        $channel = $this->getChannel($storeId);
        $phone = $this->normalizePhone($phone);

        if (!$token || !$phone || !$message) {
            return false;
        }

        $curl = curl_init(self::API_ENDPOINT);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['to' => $phone, 'message' => $message, 'channel' => $channel]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-API-Token: ' . $token],
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError) {
            $this->logger->error('RCSZilla SMS: cURL error - ' . $curlError);
            return false;
        }

        if ($httpCode !== 200) {
            $this->logger->error('RCSZilla SMS: HTTP ' . $httpCode . ' sending to ' . $phone . ' - ' . $response);
            return false;
        }

        $data = json_decode((string) $response, true);

        return !empty($data['success']);
    }

    public function applyOrderVars(string $template, \Magento\Sales\Model\Order $order, string $statusName): string
    {
        $total = number_format((float) $order->getGrandTotal(), 2) . ' ' . $order->getOrderCurrencyCode();
        $storeUrl = $this->scopeConfig->getValue('web/unsecure/base_url', ScopeInterface::SCOPE_STORE, $order->getStoreId());
        $billingAddress = $order->getBillingAddress();
        $telephone = $billingAddress ? (string) $billingAddress->getTelephone() : '';
        $search = ['{order_id}', '{order_date}', '{order_total}', '{first_name}', '{last_name}', '{telephone}', '{order_status}', '{store_name}', '{store_url}'];
        $replace = [
            $order->getIncrementId(),
            substr((string) $order->getCreatedAt(), 0, 10),
            $total,
            $order->getCustomerFirstname(),
            $order->getCustomerLastname(),
            $telephone,
            $statusName,
            $this->scopeConfig->getValue('general/store_information/name', ScopeInterface::SCOPE_STORE, $order->getStoreId()),
            $storeUrl,
        ];

        return str_replace($search, $replace, $template);
    }

    public function applyCustomerVars(string $template, \Magento\Customer\Model\Customer $customer): string
    {
        $storeUrl = $this->scopeConfig->getValue('web/unsecure/base_url', ScopeInterface::SCOPE_STORE, $customer->getStoreId());
        $search = ['{first_name}', '{last_name}', '{email}', '{store_name}', '{store_url}'];
        $replace = [
            $customer->getFirstname(),
            $customer->getLastname(),
            $customer->getEmail(),
            $this->scopeConfig->getValue('general/store_information/name', ScopeInterface::SCOPE_STORE, $customer->getStoreId()),
            $storeUrl,
        ];

        return str_replace($search, $replace, $template);
    }

    private function normalizePhone(string $phone): string
    {
        $clean = preg_replace('/[^\d+]/', '', trim($phone));
        if ($clean === '') {
            return '';
        }

        if ($clean[0] !== '+' && strlen($clean) === 10 && $clean[0] === '0') {
            $clean = '+4' . $clean;
        }

        return $clean;
    }
}
