<?php

namespace Tests\Feature;

use App\Models\AbonnementAtelier;
use App\Models\AbonnementPlan;
use App\Models\Affectation;
use App\Models\Atelier;
use App\Models\CanalDepot;
use App\Models\Client;
use App\Models\Mesure;
use App\Models\Paiement;
use App\Models\Permission;
use App\Models\Rendezvous;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AtelierTest extends TestCase
{
    use RefreshDatabase;

    private int $tel = 70000000;

    private function atelier(string $nom = 'A'): Atelier
    {
        $a = Atelier::create(['nom' => $nom, 'date_creation' => now()]);
        AbonnementAtelier::create(['atelier_id' => $a->id, 'plan_id' => AbonnementPlan::value('id'), 'statut' => 'ACTIVE', 'date_debut' => now(), 'date_fin' => now()->addYear()]);

        return $a;
    }

    private function user(?Atelier $a, string $role): Utilisateur
    {
        $t = (string) $this->tel++;

        return Utilisateur::create(['prenom' => 'Pre', 'nom' => 'Nom', 'email' => "$t@t.test", 'telephone' => $t, 'mot_de_passe' => Hash::make('1234'), 'role' => $role, 'actif' => true, 'atelier_id' => $a?->id]);
    }

    private function client(Atelier $a, ?float $prix = 10000): Client
    {
        $c = Client::create(['nom' => 'Diallo', 'prenom' => 'Awa', 'contact' => '76000000', 'sexe' => 'Femme', 'atelier_id' => $a->id]);
        Mesure::create(['client_id' => $c->id, 'atelier_id' => $a->id, 'date_mesure' => now(), 'type_vetement' => 'ROBE', 'sexe' => 'Femme', 'prix' => $prix]);

        return $c->load('mesures', 'paiements');
    }

    private function commande(array $prix, $avance): array
    {
        return ['nom' => 'N', 'prenom' => 'P', 'sexe' => 'Homme', 'avance' => $avance,
            'mesures_json' => json_encode(array_map(fn ($p) => ['typeVetement' => 'HOMME', 'prix' => $p, 'selectedModelId' => ''], $prix))];
    }

    public function test_avance_acceptee_sans_prix_et_recu_a_definir(): void
    {
        $this->actingAs($this->user($this->atelier(), 'PROPRIETAIRE'));

        $this->postJson('/clients', $this->commande([''], 5000))->assertOk()
            ->assertJsonPath('receipt.prixADefinir', true)->assertJsonPath('receipt.montant', 5000);
        $this->assertSame(5000.0, (float) Paiement::sum('montant'));
        $this->postJson('/clients', $this->commande(['10000', ''], 15000))->assertOk();
        $this->postJson('/clients', $this->commande(['10000'], 15000))->assertStatus(422);
        $this->postJson('/clients', $this->commande(['10000'], 4000))->assertOk()
            ->assertJsonPath('receipt.prixADefinir', false)->assertJsonPath('receipt.resteAPayer', 6000);
    }

    public function test_client_jamais_solde_tant_qu_un_prix_manque(): void
    {
        $a = $this->atelier();
        $c = $this->client($a);
        Mesure::create(['client_id' => $c->id, 'atelier_id' => $a->id, 'date_mesure' => now(), 'type_vetement' => 'JUPE', 'sexe' => 'Femme', 'prix' => null]);
        Paiement::create(['montant' => 10000, 'moyen' => 'ESPECES', 'type_paiement' => 'CLIENT', 'client_id' => $c->id, 'atelier_id' => $a->id]);

        $this->assertFalse($c->fresh()->resumePaiement()['estSolde']);
        $this->actingAs($this->user($a, 'PROPRIETAIRE'));
        foreach (["/clients/$c->id", "/clients/$c->id/recu", "/paiements/recu/client/$c->id", '/paiements'] as $url) {
            $this->get($url)->assertOk()->assertSee('définir');
        }
    }

    public function test_proprietaire_cree_un_tailleur_sans_email_qui_peut_se_connecter(): void
    {
        foreach (['AFFECTATION_VOIR', 'AFFECTATION_MODIFIER', 'CLIENT_VOIR', 'MODELE_VOIR', 'RENDEZ_VOUS_VOIR', 'PAIEMENT_CREER'] as $code) {
            Permission::create(['code' => $code]);
        }
        $a = $this->atelier();
        $this->actingAs($this->user($a, 'PROPRIETAIRE'));
        $form = ['prenom' => 'Ali', 'nom' => 'Keita', 'telephone' => '78111111', 'mot_de_passe' => '1234', 'mot_de_passe_confirmation' => '1234', 'role' => 'TAILLEUR', '_creation' => 1];

        $this->post('/utilisateurs', $form)->assertSessionHasNoErrors()->assertRedirect();
        $t = Utilisateur::where('telephone', '78111111')->firstOrFail();
        $this->assertSame($a->id, $t->atelier_id);
        $this->assertCount(5, $t->permissions);

        $this->from('/parametres?section=utilisateurs')->followingRedirects()->post('/utilisateurs', $form)->assertSee('déjà utilisé');
        $this->post('/utilisateurs', ['role' => 'SUPERADMIN', 'telephone' => '78111112'] + $form)->assertSessionHasErrors('role');

        $this->post('/logout');
        $this->post('/login', ['telephone' => '78111111', 'password' => '1234'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($t);
    }

    public function test_gestion_des_utilisateurs_cloisonnee(): void
    {
        $a = $this->atelier();
        $b = $this->atelier('B');
        $prop = $this->user($a, 'PROPRIETAIRE');
        $tailleur = $this->user($a, 'TAILLEUR');
        $autre = $this->user($b, 'TAILLEUR');
        $super = $this->user(null, 'SUPERADMIN');

        foreach ([$autre, $super] as $cible) {
            $this->actingAs($prop)->delete("/utilisateurs/$cible->id")->assertNotFound();
            $this->patch("/utilisateurs/$cible->id/activation")->assertNotFound();
            $this->post("/utilisateurs/$cible->id/permissions")->assertNotFound();
            $this->put("/utilisateurs/$cible->id", ['mot_de_passe' => 'pirate', 'mot_de_passe_confirmation' => 'pirate'])->assertNotFound();
        }
        $this->patch("/utilisateurs/$prop->id/activation")->assertStatus(422);
        $this->patch("/utilisateurs/$tailleur->id/activation")->assertRedirect();
        $this->assertFalse($tailleur->fresh()->actif);

        // Modifier son propre compte ne change pas son rôle.
        $this->put("/utilisateurs/$prop->id", ['prenom' => 'Neuf', 'nom' => 'Nom', 'telephone' => $prop->telephone, 'role' => 'TAILLEUR'])->assertSessionHasNoErrors();
        $this->assertSame(['Neuf', 'PROPRIETAIRE'], [$prop->fresh()->prenom, $prop->fresh()->role]);

        foreach (['SECRETAIRE', 'TAILLEUR'] as $role) {
            $u = $this->user($a, $role);
            $this->actingAs($u)->get('/utilisateurs')->assertForbidden();
            $this->put("/utilisateurs/$prop->id", [])->assertForbidden();
        }
    }

    public function test_api_escalade_de_privileges_refusee(): void
    {
        $a = $this->atelier();
        $b = $this->atelier('B');
        $t = $this->user($a, 'TAILLEUR');
        $prop = $this->user($a, 'PROPRIETAIRE');
        $autre = $this->user($b, 'PROPRIETAIRE');

        $this->actingAs($t, 'sanctum');
        $this->putJson("/api/utilisateurs/$t->id", ['role' => 'SUPERADMIN', 'atelier_id' => $b->id])->assertOk();
        $this->assertSame(['TAILLEUR', $a->id], [$t->fresh()->role, $t->fresh()->atelier_id]);
        $this->postJson('/api/utilisateurs', ['prenom' => 'Xx', 'nom' => 'Yy', 'telephone' => '79999999', 'mot_de_passe' => '1234', 'role' => 'SUPERADMIN'])->assertForbidden();
        $this->deleteJson("/api/utilisateurs/$prop->id")->assertForbidden();
        $this->deleteJson("/api/ateliers/$b->id")->assertForbidden();
        $this->getJson('/api/paiements/statistiques')->assertForbidden();

        $this->actingAs($prop, 'sanctum');
        $this->postJson('/api/utilisateurs', ['prenom' => 'Xx', 'nom' => 'Yy', 'telephone' => '79999999', 'mot_de_passe' => '1234', 'role' => 'SUPERADMIN'])->assertStatus(422);
        $this->postJson('/api/utilisateurs', ['prenom' => 'Xx', 'nom' => 'Yy', 'telephone' => '79999999', 'mot_de_passe' => '1234', 'role' => 'TAILLEUR', 'atelier_id' => $b->id])
            ->assertCreated()->assertJsonPath('atelierId', $a->id);
        $this->getJson("/api/utilisateurs/$autre->id")->assertForbidden();
        $this->getJson('/api/ateliers')->assertOk()->assertJsonCount(1);
        foreach (["paiements/statistiques?atelierId=$b->id", "paiements/clients/recherche?atelierId=$b->id", "affectations?atelierId=$b->id", "affectations/formulaire-data?atelierId=$b->id", "dashboard/statistiques/$b->id", "dashboard/tailleur/$autre->id/statistiques", "modeles/atelier/$b->id", "clients/modeles/atelier/$b->id", 'paiements/recu/client/due/' . $this->client($b)->id] as $url) {
            $this->getJson("/api/$url")->assertForbidden();
        }
        foreach (['paiements/statistiques', 'paiements/synthese', 'paiements/clients/recherche', 'affectations', 'affectations/formulaire-data', "modeles/atelier/$a->id", "dashboard/statistiques/$a->id", 'dashboard', 'clients', 'subscription/canaux'] as $url) {
            $this->getJson("/api/$url")->assertOk();
        }
    }

    public function test_donnees_d_un_autre_atelier_inaccessibles(): void
    {
        $a = $this->atelier();
        $b = $this->atelier('B');
        $cb = $this->client($b);
        $ca = $this->client($a);
        $tb = $this->user($b, 'TAILLEUR');

        $this->actingAs($this->user($a, 'PROPRIETAIRE'));
        $this->get("/paiements/recu/client/$cb->id")->assertNotFound();
        $this->get("/paiements/recu/tailleur/$tb->id")->assertNotFound();
        $this->postJson('/rendezvous', ['client_id' => $cb->id, 'date_rdv' => now()->addDay(), 'type_rendezvous' => 'LIVRAISON'])->assertNotFound();
        $this->post('/affectations', ['selected_mesures' => [$ca->mesures[0]->id], 'tailleur_id' => $tb->id])->assertNotFound();
        $this->actingAs($this->user($a, 'TAILLEUR'));
        foreach (['/paiements', '/rendezvous', '/modeles', '/mesures/nouveau'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/affectations')->assertOk();
    }

    public function test_api_mesure_ne_change_pas_d_atelier(): void
    {
        $a = $this->atelier();
        $b = $this->atelier('B');
        $c = $this->client($a);
        $m = $c->mesures[0];
        $this->actingAs($this->user($a, 'PROPRIETAIRE'), 'sanctum')
            ->putJson("/api/clients/$c->id/mesures/$m->id", ['atelier_id' => $b->id, 'photo_path' => 'qr_depot/x.png', 'prix' => 5])->assertOk();
        $this->assertSame([$a->id, null, 5.0], [$m->fresh()->atelier_id, $m->fresh()->photo_path, $m->fresh()->prix]);
    }

    public function test_compte_desactive_coupe_immediatement(): void
    {
        $u = $this->user($this->atelier(), 'PROPRIETAIRE');
        $token = $u->createToken('t')->plainTextToken;
        $u->update(['actif' => false]);
        $this->withToken($token)->getJson('/api/clients')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->actingAs($u->fresh(), 'web')->get('/dashboard')->assertRedirect('/login');
    }

    public function test_fichier_executable_refuse(): void
    {
        Storage::fake('public');
        $a = $this->atelier();
        $c = $this->client($a);
        $this->actingAs($this->user($a, 'PROPRIETAIRE'));
        foreach (['x.php' => '<?php system($_GET["c"]);', 'x.jpg' => '<?php echo 1;', 'x.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', 'x.html' => '<html><script>1</script></html>'] as $nom => $contenu) {
            $chemin = tempnam(sys_get_temp_dir(), 'up');
            file_put_contents($chemin, $contenu);
            $this->postJson("/clients/$c->id/mesures", ['type_vetement' => 'ROBE', 'photo' => new UploadedFile($chemin, $nom, null, null, true)])->assertStatus(422);
            unlink($chemin);
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->postJson("/clients/$c->id/mesures", ['type_vetement' => 'ROBE', 'photo' => UploadedFile::fake()->image('ok.jpg')])->assertOk();
    }

    public function test_rendez_vous_creer_deplacer_et_controler_le_paiement(): void
    {
        $a = $this->atelier();
        $c = $this->client($a);
        $this->actingAs($this->user($a, 'SECRETAIRE'));
        $this->postJson('/rendezvous', ['client_id' => $c->id, 'mesure_id' => $c->mesures[0]->id, 'date_rdv' => now()->addDay()->format('Y-m-d\TH:i'), 'type_rendezvous' => 'ESSAYAGE', 'notes' => 'garder'])->assertOk();
        $rdv = Rendezvous::firstOrFail();
        $rdv->update(['notes' => 'garder']);

        $this->put("/rendezvous/$rdv->id", ['date_rdv' => '2030-01-02T10:00', 'statut' => 'TERMINE'])->assertSessionHasNoErrors();
        $rdv->refresh();
        $this->assertSame(['2030-01-02 10:00', 'garder', 'PLANIFIE'], [$rdv->date_rdv->format('Y-m-d H:i'), $rdv->notes, $rdv->statut]);

        $this->patch("/rendezvous/$rdv->id/statut", ['statut' => 'TERMINE'])->assertSessionHas('error');
        Paiement::create(['montant' => 10000, 'moyen' => 'ESPECES', 'type_paiement' => 'CLIENT', 'client_id' => $c->id, 'atelier_id' => $a->id]);
        $this->patchJson("/rendezvous/$rdv->id/pret")->assertOk()->assertJsonPath('receipt.typeTicket', 'RDV_READY');
        $this->patch("/rendezvous/$rdv->id/statut", ['statut' => 'TERMINE'])->assertSessionHas('success');
        foreach (['', '?filter=aujourd_hui', '?filter=a_venir', '?filter=tous'] as $q) {
            $this->get("/rendezvous$q")->assertOk();
        }
        $this->get('/rendezvous?filter=tous')->assertSee('Awa Diallo')->assertSee('Récupéré');
    }

    public function test_canaux_d_abonnement_configurables_avec_qr(): void
    {
        Storage::fake('public');
        $a = $this->atelier();
        $prop = $this->user($a, 'PROPRIETAIRE');
        $canaux = [
            'ORANGE_MONEY' => ['type' => 'numero', 'valeur' => '71 22 33 44', 'actif' => 1],
            'WAVE' => ['type' => 'marchand', 'valeur' => 'M-123', 'actif' => 1],
            'MOBICASH' => ['type' => 'numero', 'valeur' => '67205736', 'actif' => 0],
        ];
        $this->actingAs($prop)->put('/parametres/abonnements/canaux', ['canaux' => $canaux])->assertForbidden();

        $this->actingAs($this->user(null, 'SUPERADMIN'));
        $this->put('/parametres/abonnements/canaux', ['canaux' => $canaux, 'qr' => ['WAVE' => UploadedFile::fake()->image('qr.png')]])->assertSessionHasNoErrors();
        $this->get('/parametres?section=abonnement-tarifs')->assertOk()->assertSee('71223344');
        $wave = CanalDepot::where('canal', 'WAVE')->first();
        Storage::disk('public')->assertExists($wave->qr);
        $this->put('/parametres/abonnements/canaux', ['canaux' => ['ORANGE_MONEY' => ['type' => 'numero', 'valeur' => '', 'actif' => 1]]])->assertSessionHasErrors();

        $this->actingAs($prop)->get('/abonnement')->assertOk()->assertSee('71 22 33 44')->assertSee('M-123')->assertSee($wave->qr)->assertDontSee('MobiCash');
        AbonnementPlan::query()->update(['prix' => 5000]);
        $envoi = ['plan_code' => 'MENSUEL', 'preuve' => UploadedFile::fake()->image('p.jpg')];
        $this->post('/abonnement/paiement', $envoi + ['mode_paiement' => 'MOBICASH'])->assertSessionHasErrors('mode_paiement');
        $this->post('/abonnement/paiement', $envoi + ['mode_paiement' => 'WAVE'])->assertSessionHasNoErrors();

        // Abonnement expiré : numéros visibles depuis la connexion.
        AbonnementAtelier::query()->update(['date_fin' => now()->subDay(), 'statut' => 'EXPIRED']);
        \App\Models\AbonnementPaiement::query()->delete();
        $this->post('/logout');
        $this->from('/login')->followingRedirects()->post('/login', ['telephone' => $prop->telephone, 'password' => '1234'])->assertSee('71 22 33 44')->assertSee($wave->qr);

        $this->actingAs($this->user(null, 'SUPERADMIN'))->put('/parametres/abonnements/canaux', ['canaux' => $canaux, 'retirer_qr' => ['WAVE']])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($wave->qr);
    }

    public function test_whatsapp_pdf_puis_image_si_bloque(): void
    {
        config(['services.whatsapp.token' => 'x', 'services.whatsapp.phone_number_id' => '1']);
        $a = $this->atelier();
        $this->client($a);
        $this->actingAs($this->user($a, 'PROPRIETAIRE'));
        $envoi = ['phone' => '76000000', 'text' => 'Reçu', 'reference' => 'CMD-1', 'pdf' => 'data:application/pdf;base64,' . base64_encode('%PDF'), 'image' => 'data:image/png;base64,' . base64_encode('png')];

        $bloquerPdf = false;
        Http::fake(function ($r) use (&$bloquerPdf) {
            if (str_ends_with($r->url(), '/media')) {
                return Http::response(['id' => 'm1']);
            }

            return Http::response([], $bloquerPdf && $r['type'] === 'document' ? 400 : 200);
        });
        $this->postJson('/whatsapp/send-receipt', $envoi)->assertOk()->assertJson(['success' => true, 'method' => 'pdf']);
        $bloquerPdf = true;
        $this->postJson('/whatsapp/send-receipt', $envoi)->assertOk()->assertJson(['success' => true, 'method' => 'image']);
        $this->postJson('/whatsapp/send-receipt', ['phone' => '99999999'] + $envoi)->assertForbidden();
    }

    public function test_api_bloquee_quand_abonnement_expire(): void
    {
        $a = $this->atelier();
        $prop = $this->user($a, 'PROPRIETAIRE');
        $tailleur = $this->user($a, 'TAILLEUR');
        $abonnement = fn (array $v) => AbonnementAtelier::where('atelier_id', $a->id)->update($v);

        $this->actingAs($prop, 'sanctum')->getJson('/api/clients')->assertOk();

        foreach ([['date_fin' => now()->subDay()], ['date_fin' => now()->addYear(), 'statut' => 'EXPIRED']] as $etat) {
            $abonnement($etat);
            foreach (['/api/clients', '/api/dashboard', "/api/rendezvous/atelier/$a->id/tous", '/api/utilisateurs'] as $url) {
                $this->actingAs($prop, 'sanctum')->getJson($url)->assertStatus(402)->assertJson(['code' => 'SUBSCRIPTION_EXPIRED']);
            }
            $this->actingAs($tailleur, 'sanctum')->getJson('/api/affectations')->assertStatus(402);
            // Il faut pouvoir se connecter, voir son abonnement et payer.
            $this->postJson('/api/auth/login', ['telephone' => $prop->telephone, 'password' => '1234'])->assertOk();
            $this->actingAs($prop, 'sanctum')->getJson('/api/auth/me')->assertOk();
            foreach (['current', 'plans', 'canaux', 'payments'] as $u) {
                $this->getJson("/api/subscription/$u")->assertOk();
            }
        }
        Storage::fake('public');
        $this->post('/api/subscription/payments/manual-submit', ['plan_code' => 'MENSUEL', 'mode_paiement' => 'WAVE', 'preuve' => UploadedFile::fake()->image('p.jpg')])->assertCreated();

        // SuperAdmin et autres ateliers ne sont pas touchés ; le renouvellement débloque.
        $this->actingAs($this->user(null, 'SUPERADMIN'), 'sanctum')->getJson('/api/ateliers')->assertOk();
        $this->actingAs($this->user($this->atelier('B'), 'PROPRIETAIRE'), 'sanctum')->getJson('/api/clients')->assertOk();
        $abonnement(['statut' => 'ACTIVE', 'date_fin' => null]);
        $this->actingAs($prop, 'sanctum')->getJson('/api/clients')->assertOk();
    }

    public function test_tableau_de_bord_sans_satisfaction_inventee(): void
    {
        $a = $this->atelier();
        $t = $this->user($a, 'TAILLEUR');
        $c = $this->client($a);
        Affectation::create(['client_id' => $c->id, 'mesure_id' => $c->mesures->first()->id, 'tailleur_id' => $t->id, 'atelier_id' => $a->id, 'statut' => 'TERMINE', 'prix_tailleur' => 1000, 'date_creation' => now()]);

        $this->actingAs($this->user($a, 'PROPRIETAIRE'))->get('/dashboard')->assertOk()
            ->assertSee('Performance des tailleurs')->assertSee('1 terminées')->assertDontSee('bg-primary-subtle text-primary border', false);
    }

    public function test_version_pour_le_rechargement_automatique(): void
    {
        $prop = $this->user($this->atelier(), 'PROPRIETAIRE');
        $v = \App\Support\VersionApp::actuelle();
        $r = $this->actingAs($prop)->getJson('/version')->assertOk()->assertExactJson(['version' => $v]);
        $this->assertEmpty($r->headers->getCookies());
        $this->assertNull($prop->fresh()->last_seen_at);

        $this->get('/dashboard')->assertOk()->assertSee($v);
        $this->post('/logout');
        $this->get('/login')->assertOk()->assertSee($v);
    }

    public function test_mesure_longueur_sous_les_seins(): void
    {
        $a = $this->atelier();
        $prop = $this->user($a, 'PROPRIETAIRE');
        $this->actingAs($prop);

        // Saisie à l'ajout du client, avec double mesure, pour robe et jupe.
        $envoi = $this->commande(['10000', '5000'], 0);
        $envoi['sexe'] = 'Femme';
        $envoi['mesures_json'] = json_encode([
            ['typeVetement' => 'ROBE', 'prix' => '10000', 'selectedModelId' => '', 'robe_fesse' => '100', 'robe_longueur_poitrine' => '26', 'robe_longueur_sous_seins' => '33,5 | 34'],
            ['typeVetement' => 'JUPE', 'prix' => '5000', 'selectedModelId' => '', 'jupe_longueur_sous_seins' => '31'],
        ]);
        $this->postJson('/clients', $envoi)->assertOk();
        $robe = Mesure::where('type_vetement', 'ROBE')->firstOrFail();
        $this->assertSame(['100', '26', '33.5 | 34'], [$robe->fesse, $robe->longueur_poitrine, $robe->longueur_sous_seins]);
        $this->assertSame('31', Mesure::where('type_vetement', 'JUPE')->value('longueur_sous_seins'));

        // Modification puis lecture par l'application mobile.
        $this->putJson("/clients/$robe->client_id/mesures/$robe->id", ['longueur_sous_seins' => '35'])->assertOk();
        $this->actingAs($prop, 'sanctum')->getJson("/api/clients/$robe->client_id/mesures")->assertOk()->assertSee('"longueurSousSeins":"35"', false);

        $this->get('/clients/nouveau')->assertOk()->assertSee('LSS')->assertSee('LP / LS')->assertSee('F / H');
        foreach (['/clients', "/clients/$robe->client_id", '/mesures/nouveau'] as $url) {
            $this->get($url)->assertOk()->assertSee('(LSS)')->assertSee('(LP / LS)')->assertSee('(F / H)');
        }
    }

    public function test_album_range_femme_et_homme(): void
    {
        Storage::fake('public');
        $a = $this->atelier();
        $photo = fn (string $cat, ?Atelier $at = null) => \App\Models\Modele::create(['nom' => '', 'categorie' => $cat, 'est_actif' => true, 'atelier_id' => ($at ?? $a)->id, 'date_creation' => now()]);
        $voit = fn (string $rayon) => $this->get('/modeles?rayon=' . $rayon)->assertOk()->viewData('modeles')->pluck('id')->sort()->values()->all();
        $trie = fn (...$m) => collect($m)->pluck('id')->sort()->values()->all();
        [$robe, $homme, $vrac, $ailleurs] = [$photo('ROBE'), $photo('HOMME'), $photo('AUTRE'), $photo('AUTRE', $this->atelier('B'))];
        $this->actingAs($this->user($a, 'PROPRIETAIRE'));

        $this->assertSame($trie($robe), $voit('femme'));
        $this->assertSame($trie($homme), $voit('homme'));
        $this->assertSame($trie($vrac), $voit('a_classer'));
        $this->assertSame($trie($robe, $homme, $vrac), $voit('tous'));
        $this->assertSame($trie($robe, $homme, $vrac), $voit('inconnu'));

        // Ranger une ancienne photo ; une robe garde sa catégorie ; pas celle d'un autre atelier.
        $this->patchJson("/modeles/$vrac->id/classer", ['categorie' => 'FEMME'])->assertOk();
        $this->patchJson("/modeles/$robe->id/classer", ['categorie' => 'FEMME'])->assertOk();
        $this->assertSame($trie($robe, $vrac), $voit('femme'));
        $this->assertSame('ROBE', $robe->fresh()->categorie);
        $this->patchJson("/modeles/$vrac->id/classer", ['categorie' => 'X'])->assertStatus(422);
        $this->patchJson("/modeles/$ailleurs->id/classer", ['categorie' => 'HOMME'])->assertNotFound();

        // Ajout direct dans un rayon.
        $this->postJson('/modeles/rapide', ['categorie' => 'HOMME', 'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])->assertOk();
        $this->assertCount(3, $voit('homme'));
        $this->postJson('/modeles/rapide', ['categorie' => 'HOMME', 'photos' => [UploadedFile::fake()->image('c.jpg')->size(11000)]])->assertStatus(422);
        $this->get('/modeles?rayon=homme&page=9')->assertRedirect();

        $this->actingAs($this->user($a, 'TAILLEUR'))->patchJson("/modeles/$vrac->id/classer", ['categorie' => 'HOMME'])->assertForbidden();
    }

    public function test_mesures_pagne_genou_patte(): void
    {
        $a = $this->atelier();
        $prop = $this->user($a, 'PROPRIETAIRE');
        $this->actingAs($prop);
        $cas = ['ROBE' => ['longueur_pagne', 'longueurPagne'], 'JUPE' => ['longueur_genou', 'longueurGenou'], 'HOMME' => ['longueur_patte', 'longueurPatte']];
        $envoi = $this->commande([''], 0);
        $envoi['mesures_json'] = json_encode(collect($cas)->map(fn ($c, $type) => ['typeVetement' => $type, 'prix' => '1000', 'selectedModelId' => '', strtolower($type) . '_' . $c[0] => '41,5 | 42'])->values());
        $this->postJson('/clients', $envoi)->assertOk();

        foreach ($cas as $type => [$colonne, $cleApi]) {
            $m = Mesure::where('type_vetement', $type)->firstOrFail();
            $this->assertSame('41.5 | 42', $m->$colonne);
            $this->actingAs($prop)->putJson("/clients/$m->client_id/mesures/$m->id", [$colonne => '50'])->assertOk();
            $this->actingAs($prop, 'sanctum')->getJson("/api/clients/$m->client_id/mesures")->assertOk()->assertSee("\"$cleApi\":\"50\"", false);

            // Ancien formulaire de commande.
            $this->actingAs($prop)->post('/mesures', ['nom' => 'Z', 'prenom' => $type, 'contact' => '7000' . random_int(1000, 9999), 'sexe' => $type === 'HOMME' ? 'Homme' : 'Femme', 'type_vetement' => ucfirst(strtolower($type)), strtolower($type) . '_' . $colonne => '60'])->assertSessionHasNoErrors();
            $this->assertSame(1, Mesure::where($colonne, '60')->count());
        }
        foreach (['/clients', '/clients/nouveau', "/clients/$m->client_id", '/mesures/nouveau'] as $url) {
            $this->get($url)->assertOk()->assertSee('LPG')->assertSee('LG')->assertSee('LPT');
        }
    }
}
