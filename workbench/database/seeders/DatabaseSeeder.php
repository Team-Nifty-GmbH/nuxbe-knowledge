<?php

namespace Workbench\Database\Seeders;

use FluxErp\Models\Category;
use FluxErp\Models\Currency;
use FluxErp\Models\Language;
use FluxErp\Models\Role;
use FluxErp\Models\Tenant;
use FluxErp\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\CreateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

/**
 * Invented demo data for the screenshots of the user guide, the inn "Landgasthof Sonne".
 * Login: demo@landgasthof-sonne.test / password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $german = Language::query()->firstOrCreate(
            ['language_code' => 'de'],
            ['name' => 'Deutsch', 'iso_name' => 'de', 'is_default' => true]
        );
        $english = Language::query()->firstOrCreate(['language_code' => 'en'], ['name' => 'English', 'iso_name' => 'en']);
        Currency::query()->firstOrCreate(['iso' => 'EUR'], ['name' => 'Euro', 'symbol' => '€', 'is_default' => true]);
        Tenant::query()->first() ?? Tenant::factory()->create(['name' => 'Landgasthof Sonne', 'is_default' => true]);

        $admin = User::query()->create([
            'firstname' => 'Julia',
            'lastname' => 'Brandt',
            'email' => 'demo@landgasthof-sonne.test',
            'password' => 'password',
            'language_id' => $german->getKey(),
            'is_active' => true,
        ]);
        $admin->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $roles = collect(['Küche', 'Service', 'Verwaltung'])
            ->mapWithKeys(fn (string $name): array => [$name => Role::findOrCreate($name, 'web')]);

        foreach ([['Jonas', 'Berger', 'Küche'], ['Anna', 'Keller', 'Service'], ['Clara', 'Schäfer', 'Verwaltung']] as [$first, $last, $role]) {
            User::query()->create([
                'firstname' => $first,
                'lastname' => $last,
                'email' => strtolower($first).'@landgasthof-sonne.test',
                'password' => 'password',
                'language_id' => $german->getKey(),
                'is_active' => true,
            ])->assignRole($roles[$role]);
        }

        Auth::login($admin);

        $category = fn (string $name, int $sort, ?Category $parent = null): Category => Category::query()->create([
            'model_type' => morph_alias(KnowledgeArticle::class),
            'name' => $name,
            'parent_id' => $parent?->getKey(),
            'sort_number' => $sort,
            'is_active' => true,
        ]);

        $kitchen = $category('Küche', 1);
        $hygiene = $category('Hygiene', 1, $kitchen);
        $service = $category('Service', 2);
        $office = $category('Verwaltung', 3);

        $create = fn (array $data): KnowledgeArticle => CreateKnowledgeArticle::make($data)->validate()->execute();

        $closing = $create([
            'title' => 'Kassenabschluss am Abend',
            'categories' => [$service->getKey()],
            'content' => '<h2>Vor dem Abschluss</h2><ul><li>Alle offenen Tische abrechnen</li><li>Trinkgeldkasse zählen</li></ul>'
                .'<h2>Abschluss an der Kasse</h2><ol><li>Tagesabschluss drucken</li><li>Bargeld zählen und in den Tresor legen</li></ol>',
        ]);
        UpdateKnowledgeArticle::make([
            'id' => $closing->getKey(),
            'content' => '<h2>Vor dem Abschluss</h2><ul><li>Alle offenen Tische abrechnen</li><li>Trinkgeldkasse zählen</li><li>Gutscheine gegen die Liste prüfen</li></ul>'
                .'<h2>Abschluss an der Kasse</h2><ol><li>Tagesabschluss drucken</li><li>Bargeld zählen und in den Tresor legen</li><li>Beleg in den Ordner „Kasse“ heften</li></ol>'
                .'<h2>Wenn die Kasse nicht stimmt</h2><p>Differenz auf dem Beleg notieren und Frau Schäfer in der Verwaltung Bescheid geben.</p>',
            'change_summary' => 'Gutscheine und Differenzen ergänzt',
        ])->validate()->execute();
        UpdateKnowledgeArticle::make([
            'id' => $closing->getKey(),
            'title' => 'Kassenabschluss am Abend',
            'change_summary' => 'Ablage der Belege präzisiert',
        ])->validate()->execute();

        $create([
            'title' => 'Reinigungsplan Kühlhaus',
            'categories' => [$hygiene->getKey()],
            'content' => '<h2>Täglich</h2><ul><li>Boden wischen</li><li>Temperatur ins Protokoll eintragen</li></ul><h2>Wöchentlich</h2><ul><li>Regale leeren und auswaschen</li></ul>',
        ]);
        $create([
            'title' => 'Allergene auf der Speisekarte kennzeichnen',
            'categories' => [$kitchen->getKey(), $service->getKey()],
            'content' => '<p>Jedes Gericht auf der Karte trägt die Kennbuchstaben der enthaltenen Allergene.</p><table><thead><tr><th>Buchstabe</th><th>Allergen</th></tr></thead><tbody><tr><td>A</td><td>Glutenhaltiges Getreide</td></tr><tr><td>C</td><td>Eier</td></tr><tr><td>G</td><td>Milch</td></tr></tbody></table>',
        ]);
        $create([
            'title' => 'Tischreservierung am Telefon',
            'categories' => [$service->getKey()],
            'content' => '<p>Name, Personenzahl, Uhrzeit und Rückrufnummer aufnehmen. Bei Gruppen ab acht Personen das Menüangebot anbieten.</p>',
        ]);
        $create([
            'title' => 'Urlaubsantrag stellen',
            'categories' => [$office->getKey()],
            'visibility_mode' => 'whitelist',
            'roles' => [['role_id' => $roles['Verwaltung']->getKey(), 'permission_level' => 'edit']],
            'content' => '<p>Urlaub bitte spätestens vier Wochen vorher bei Frau Schäfer beantragen.</p>',
        ]);
        $create([
            'title' => 'Neue Mitarbeitende einarbeiten',
            'categories' => [$office->getKey()],
            'is_published' => false,
            'content' => '<p>Checkliste für den ersten Arbeitstag, noch in Arbeit.</p>',
        ]);
        $create([
            'title' => 'WLAN für Gäste',
            'content' => '<p>Das Gäste WLAN heißt „Sonne Gast“. Das Kennwort hängt an der Theke aus und wechselt jeden Monat.</p>',
        ]);

        $this->english([$kitchen, $hygiene, $service, $office], $english);
    }

    /**
     * English translations, so the language switch and the English screenshots show English content.
     */
    protected function english(array $categories, Language $english): void
    {
        Session::put('selectedLanguageId', $english->getKey());

        foreach (array_combine(['Kitchen', 'Hygiene', 'Service', 'Office'], $categories) as $name => $category) {
            $category->name = $name;
            $category->save();
        }

        $texts = [
            'Kassenabschluss am Abend' => ['Closing the till at night',
                '<h2>Before closing</h2><ul><li>Settle all open tables</li><li>Count the tip jar</li><li>Check vouchers against the list</li></ul>'
                .'<h2>Closing at the till</h2><ol><li>Print the daily report</li><li>Count the cash and put it in the safe</li><li>File the receipt in the "Till" folder</li></ol>'
                .'<h2>If the till does not balance</h2><p>Note the difference on the receipt and tell Ms Schäfer in the office.</p>'],
            'Reinigungsplan Kühlhaus' => ['Cold room cleaning plan',
                '<h2>Daily</h2><ul><li>Mop the floor</li><li>Enter the temperature in the log</li></ul><h2>Weekly</h2><ul><li>Empty and wash the shelves</li></ul>'],
            'Allergene auf der Speisekarte kennzeichnen' => ['Marking allergens on the menu',
                '<p>Every dish on the menu carries the letters of the allergens it contains.</p><table><thead><tr><th>Letter</th><th>Allergen</th></tr></thead><tbody><tr><td>A</td><td>Cereals containing gluten</td></tr><tr><td>C</td><td>Eggs</td></tr><tr><td>G</td><td>Milk</td></tr></tbody></table>'],
            'Tischreservierung am Telefon' => ['Taking a table reservation by phone',
                '<p>Take down name, party size, time and a call back number. Offer the set menu to groups of eight or more.</p>'],
            'Urlaubsantrag stellen' => ['Requesting leave',
                '<p>Please request leave from Ms Schäfer at least four weeks in advance.</p>'],
            'Neue Mitarbeitende einarbeiten' => ['Onboarding new staff',
                '<p>Checklist for the first working day, still in progress.</p>'],
            'WLAN für Gäste' => ['Guest Wi-Fi',
                '<p>The guest network is called "Sonne Gast". The password is posted at the bar and changes every month.</p>'],
        ];

        foreach ($texts as $german => [$title, $content]) {
            UpdateKnowledgeArticle::make([
                'id' => KnowledgeArticle::query()->where('slug', Str::slug($german))->value('id'),
                'title' => $title,
                'content' => $content,
                'change_summary' => 'Englische Fassung ergänzt',
            ])->validate()->execute();
        }

        Session::forget('selectedLanguageId');
    }
}
