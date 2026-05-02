<?php
declare(strict_types=1);

namespace RCSZilla\Sms\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Channel implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'sms',      'label' => __('SMS')],
            ['value' => 'whatsapp', 'label' => __('WhatsApp')],
        ];
    }
}
