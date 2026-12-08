<?php

declare(strict_types=1);

namespace app\tests\Acceptance;

use app\tests\Support\AcceptanceTester;
use yii\helpers\Url;

final class HomeCest
{
    public function ensureThatHomePageWorks(AcceptanceTester $I): void
    {
        $I->amOnPage(Url::toRoute('/site/index'));
        $I->see('Новое', '.page-header');
        $I->see('Мои задания', '.page-header');
        $I->seeElement('main > div.main-container');
        $I->seeElement('footer.page-footer');
        $I->see('Новые задания', 'main h3');
        $I->seeElement('.task-card');
        $I->seeElement('.search-form');
        $I->seeElement('.pagination-list');
    }
}
