<?php

namespace App\Support;

/**
 * Turns the feature statuses in config/arthixpay.php into copy,
 * so the website never says something is ready when it is not.
 */
class Catalog
{
    /** True when at least one payment channel or tool is live. */
    public function anythingLive(): bool
    {
        foreach ([...config('arthixpay.channels'), ...config('arthixpay.tools')] as $item) {
            if ($item['status'] === 'live') {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{question: string, answer: string}> */
    public function faqs(): array
    {
        return [
            [
                'question' => 'Which payment channels can I use today?',
                'answer' => $this->channelAnswer(),
            ],
            ...array_map(
                fn (array $faq) => $faq['answer'] === ':plan_costs' ? ['question' => $faq['question'], 'answer' => Plans::costSentence()] : $faq,
                config('arthixpay.faqs'),
            ),
        ];
    }

    private function channelAnswer(): string
    {
        $live = $this->channelNames('live');
        $beta = $this->channelNames('beta');
        $soon = $this->channelNames('soon');
        $parts = [];

        if ($live !== []) {
            $parts[] = 'Live now: '.$this->sentenceList($live).'.';
        }

        if ($beta !== []) {
            $parts[] = 'In beta: '.$this->sentenceList($beta).'.';
        }

        if ($soon !== []) {
            $parts[] = ($live === [] && $beta === [] ? 'None are open for live payments yet. ' : '')
                .'Coming soon: '.$this->sentenceList($soon).'.';
        }

        $parts[] = 'We update the label on each card when its status changes.';

        return implode(' ', $parts);
    }

    /** @return list<string> */
    private function channelNames(string $status): array
    {
        return array_values(array_column(
            array_filter(config('arthixpay.channels'), fn (array $channel) => $channel['status'] === $status),
            'name',
        ));
    }

    /** @param list<string> $items */
    private function sentenceList(array $items): string
    {
        if (count($items) < 2) {
            return implode('', $items);
        }

        $last = array_pop($items);

        return implode(', ', $items).' and '.$last;
    }
}
