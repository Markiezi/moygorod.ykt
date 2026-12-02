<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Initiative;
use App\Models\NewsArticle;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        District::query()->updateOrCreate(
            ['slug' => 'central'],
            [
                'name_ru' => 'Центральный округ',
                'name_sah' => 'Орто уокурук',
                'is_active' => true,
            ],
        );

        Initiative::query()->updateOrCreate(
            ['slug' => 'osveshchenie-ulicy'],
            [
                'title_ru' => 'Освещение улицы',
                'title_sah' => 'Уулуссаны сырдатыы',
                'summary_ru' => '78% жителей поддержали инициативу',
                'summary_sah' => 'Олохтоохтор 78% өйөөтүлэр',
                'image' => 'lighting',
                'status' => 'closed',
                'featured' => true,
                'support_count' => 78,
                'against_count' => 20,
                'abstain_count' => 2,
                'closed_on' => '2027-12-10',
            ],
        );

        Initiative::query()->updateOrCreate(
            ['slug' => 'dvor-u-shkoly'],
            [
                'title_ru' => 'Двор у школы',
                'title_sah' => 'Оскуола тиэргэнэ',
                'summary_ru' => 'Жители предлагают обновить освещение и дорожки во дворе.',
                'summary_sah' => 'Олохтоохтор тиэргэни уонна суолу саҥардарга этэллэр.',
                'image' => 'roads',
                'status' => 'active',
                'featured' => false,
                'support_count' => 0,
                'against_count' => 0,
                'abstain_count' => 0,
                'closed_on' => null,
            ],
        );

        $articles = [
            [
                'slug' => 'ochistka-dorog',
                'topic' => 'improvement',
                'title_ru' => 'В центре города проведена очистка дорог',
                'title_sah' => 'Куорат киинигэр суоллары ыраастаатылар',
                'excerpt_ru' => 'Обновления о благоустройстве и жизни города.',
                'excerpt_sah' => 'Куорат тупсарыытын уонна олоҕун туһунан сонун.',
                'body_ru' => "Коммунальные службы завершили очистку основных улиц в центре Якутска.\n\nРаботы прошли на проезжей части и пешеходных переходах. Следующий этап — дворы, которые жители отмечают на платформе.",
                'body_sah' => "Коммунальнай сулууспалар Дьокуускай киинигэр сүрүн уулуссалары ыраастаатылар.\n\nҮлэ суолга уонна пешеходнай оҥороохторго барда. Аныгыскы кэрдиис — олохтоохтор платформаҕа бэлиэтээбит тиэргэннэрэ.",
                'image' => 'roads',
                'published_on' => '2027-12-12',
            ],
            [
                'slug' => 'osveshchenie-zaversheno',
                'topic' => 'voting',
                'title_ru' => 'Голосование за освещение улицы завершено',
                'title_sah' => 'Уулуссаны сырдатыыга куолас биэрии түмүктэннэ',
                'excerpt_ru' => 'Узнайте, как распределились голоса жителей.',
                'excerpt_sah' => 'Олохтоохтор куоластара хайдах ааҕыллыбытын көрүҥ.',
                'body_ru' => "Голосование по инициативе «Освещение улицы» завершилось 10 декабря 2027 года.\n\nБольшинство участников поддержали предложение. Оно передано на рассмотрение, а ход решения будет опубликован в новостях.",
                'body_sah' => "«Уулуссаны сырдатыы» инициативатыгар куолас биэрии 2027 сыл ахсынньы 10 күнүгэр түмүктэннэ.\n\nКыттыылаахтар үгүстэрэ этиини өйөөтүлэр. Ол көрүүгэ ыытылынна, уонна решениэ хаамыыта сонуҥҥа тахсыа.",
                'image' => 'lighting',
                'published_on' => '2027-12-10',
            ],
            [
                'slug' => 'volontery-pomogli',
                'topic' => 'people',
                'title_ru' => 'Волонтёры помогли пожилым людям',
                'title_sah' => 'Волонтердар кырдьаҕас дьоҥҥо көмөлөстүлэр',
                'excerpt_ru' => 'Инициативы и люди, которые делают город лучше.',
                'excerpt_sah' => 'Куораты тупсарар дьон уонна инициативалар.',
                'body_ru' => "Городские волонтёры помогли пожилым жителям с покупками и расчисткой подходов к домам.\n\nПрисоединиться к следующим выходам можно в разделе «Волонтер».",
                'body_sah' => "Куорат волонтердара кырдьаҕас олохтоохторго атыылаһыыга уонна дьиэ ааныгар суолу ыраастааһыҥҥа көмөлөстүлэр.\n\nАныгыскы тахсыыларга «Волонтер» салаатыттан холбоһуохха сөп.",
                'image' => 'people',
                'published_on' => '2027-12-08',
            ],
        ];

        foreach ($articles as $article) {
            NewsArticle::query()->updateOrCreate(
                ['slug' => $article['slug']],
                $article,
            );
        }
    }
}
