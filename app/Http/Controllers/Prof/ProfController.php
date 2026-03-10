<?php

namespace App\Http\Controllers\Prof;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Etudiant;
use App\Filiere;
use App\Matiere;
use App\Enseignant;
use App\Seance;
use App\Absence;
use Auth;

class ProfController extends Controller
{
    public function index()
    {
        return view('Enseignant.EspaceProf');
    }
    
    public function createSeance()
    {
        $enseignant = Enseignant::where('id_user', auth::user()->id)->first();
        if (!$enseignant) {
            abort(404, "Aucun enseignant trouvé pour cet utilisateur !");
        }

        $id_prof = $enseignant->id;
        $matieres = Matiere::select('id','nom_mat')->where('id_ens', $id_prof)->get();

        return view('Enseignant.createSeance', compact('matieres','id_prof'));
    }

    public function saveSeance(Request $request)
    {
        $request->validate([
            'date' => 'required',
            'H_debut' => 'required',
            'H_fin' => 'required',
        ]);

        try {
            $seance = new Seance;
            $seance->date = $request->input('date');
            $seance->heure_debut = $request->input('H_debut');
            $seance->heure_fin = $request->input('H_fin');
            $seance->id_ens = $request->input('id_prof');
            $seance->id_mat = $request->input('matiere');
            $seance->type = $request->input('type_seance');
            $seance->active = $request->input('active');
            $seance->save();

            return redirect()->route('list.seance')->with(['success' => 'Séance ajoutée avec succès !']);
        } catch (\Exception $ex) {
            return redirect()->route('create.seance')->with(['error' => 'Erreur lors de l\'ajout de la séance !']);
        }
    }

    public function listSeance()
    {
        $enseignant = Enseignant::where('id_user', auth::user()->id)->first();
        if (!$enseignant) {
            abort(404, "Aucun enseignant trouvé pour cet utilisateur !");
        }

        $id_prof = $enseignant->id;
        $seances = Seance::with('seancematiere')->where('id_ens', $id_prof)->get();

        return view('Enseignant.listSeance', compact('seances'));
    }

    public function PageNoteAbsence($id)
    {
        $seance = Seance::findOrFail($id);
        $id_matiere = $seance->id_mat;

        $matiere = Matiere::find($id_matiere);
        if (!$matiere) {
            abort(404, "Matière introuvable !");
        }

        $filiere = $matiere->filieremat()->first();
        if (!$filiere) {
            abort(404, "Filière introuvable !");
        }

        $etudiants = Etudiant::where('id_filiere', $filiere->id)->get();

        return view('Enseignant.NoterAbsence', compact('seance','etudiants','filiere'));
    }

    public function saveAbsence(Request $request)
    {
        $request->validate([
            'absence.*.id_etu' => 'required|numeric',
            'absence.*.etat' => 'required|numeric|in:0,1',
        ]);

        $absences = $request->absence;
        $tableAbsence = [];

        try {
            foreach ($absences as $absence) {
                $tableAbsence[] = [
                    'id_sea' => $request->id_sea,
                    'id_etu' => $absence['id_etu'],
                    'etat' => $absence['etat'],
                    'justification' => $absence['justification'] ?? null,
                ];
            }

            Absence::insert($tableAbsence);
            Seance::where('id', $request->id_sea)->update(['active' => 1]);

            return redirect()->route('list.seance')->with(['success' => 'Absences enregistrées avec succès !']);
        } catch (\Exception $ex) {
            return redirect()->route('list.seance')->with(['error' => 'Erreur lors de l\'enregistrement des absences !']);
        }
    }

    public function historiqueAbsence()
    {
        $enseignant = Enseignant::where('id_user', auth::user()->id)->first();
        if (!$enseignant) {
            abort(404, "Aucun enseignant trouvé pour cet utilisateur !");
        }

        $id_prof = $enseignant->id;
        $matieres = Matiere::where('id_ens', $id_prof)->get();
        $seances = Seance::with('seancematiere')
            ->where('id_ens', $id_prof)
            ->where('active', 1)
            ->get();

        $absence = [];
        foreach ($seances as $key => $s) {
            $absence[$key] = $s->absences()->get();
        }

        return view('Enseignant.historiqueAbsence', compact('seances','absence','matieres'));
    }
}
