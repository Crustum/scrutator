<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\Table;
use TestApp\Model\Table\ArticlesTable;

describe('Table collector', function (): void {
    it('reads validationDefault rules without a database', function (): void {
        $collector = new Table(scrutatorAnalyzer());
        $validator = $collector->get(ArticlesTable::class);
        expect($validator)->not->toBeNull();
        expect($validator->rules)->toHaveKey('title');
        expect($validator->rules)->toHaveKey('email');
    });

    it('returns null for unknown tables', function (): void {
        $collector = new Table(scrutatorAnalyzer());
        expect($collector->get('App\\Missing\\Table'))->toBeNull();
    });
});
