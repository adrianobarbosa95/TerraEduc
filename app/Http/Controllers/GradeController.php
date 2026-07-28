<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Models\Grade;
use Illuminate\Http\Request;
use App\Models\ClassRoom;

use App\Models\Student;
use App\Models\Evaluation;
use Illuminate\Support\Facades\Auth;

class GradeController extends Controller
{
    public function finalResult()
{
    $teacherId = Auth::id();

    $classrooms = ClassRoom::whereHas(
        'disciplines',
        function ($query) use ($teacherId) {

            $query->where(
                'disciplines.user_id',
                $teacherId
            );

        }
    )
    ->orderBy('name')
    ->get();

    return view(
        'grades.final-result',
        compact('classrooms')
    );

}

public function closeDiscipline($classroomId, $disciplineId)
{
    $classroom = ClassRoom::findOrFail($classroomId);

    $classroom->disciplines()->updateExistingPivot(
        $disciplineId,
        [
            'status' => 'ENCERRADA'
        ]
    );

    return response()->json([
        'success' => true,
        'message' => 'Disciplina encerrada com sucesso!'
    ], 200);
}

public function openDiscipline($classroomId, $disciplineId)
{
    $classroom = ClassRoom::findOrFail($classroomId);

    $classroom->disciplines()->updateExistingPivot(
        $disciplineId,
        [
            'status' => 'ATIVA'
        ]
    );

   return response()->json([
        'success' => true,
        'message' => 'Disciplina reaberta com sucesso!'
    ], 200);
}

public function loadFinalResult(Request $request)
{
    $request->validate([
        'classroom_id' => 'required',
        'discipline_id' => 'required',
    ]);

    $classroom = ClassRoom::findOrFail($request->classroom_id);

    $discipline = Discipline::findOrFail($request->discipline_id);

    $units = $classroom->units;

    $students = Student::where('classroom_id', $classroom->id)
        ->orderBy('name')
        ->get();

    $evaluations = Evaluation::where('classroom_id', $classroom->id)
        ->where('discipline_id', $discipline->id)
        ->orderBy('unit')
        ->get()
        ->groupBy('unit');

    $grades = Grade::whereIn(
        'evaluation_id',
        $evaluations->flatten()->pluck('id')
    )->get();

    $studentsResult = [];

    $approved = 0;
    $recovery = 0;

    foreach ($students as $student) {

        $unitGrades = [];
        $sumAverage = 0;

        for ($unit = 1; $unit <= $units; $unit++) {

            $totalUnit = 0;

            if (isset($evaluations[$unit])) {

                foreach ($evaluations[$unit] as $evaluation) {

                    $grade = $grades
                        ->where('student_id', $student->id)
                        ->where('evaluation_id', $evaluation->id)
                        ->first();

                    $totalUnit += $grade->value ?? 0;
                }
            }

            $unitGrades[$unit] = round($totalUnit, 1);

            $sumAverage += $totalUnit;
        }

        $average = round($sumAverage / $units, 1);

        $status = $average >= 5
            ? 'Aprovado'
            : 'Recuperação';

        if ($status == 'Aprovado') {
            $approved++;
        } else {
            $recovery++;
        }

        if (
            $request->status == 'approved'
            && $status != 'Aprovado'
        ) {
            continue;
        }

        if (
            $request->status == 'recovery'
            && $status != 'Recuperação'
        ) {
            continue;
        }

        $studentsResult[] = [

            'student' => $student,

            'grades' => $unitGrades,

            'average' => $average,

            'status' => $status,

        ];
    }

    return response()->json([

        'classroom' => $classroom,

        'discipline' => $discipline,

        'units' => $units,

        'show_grades' => $request->boolean('show_grades'),

        'students' => $studentsResult,

        'resume' => [

            'total' => count($studentsResult),

            'approved' => $approved,

            'recovery' => $recovery,

            'approval_rate' => count($studentsResult) > 0
                ? round(($approved / count($studentsResult)) * 100, 1)
                : 0,

        ],

    ]);
}
   public function fullReport(Request $request)
{
    $teacherId = Auth::id();

    $unit = $request->unit ?? 1;

    $classrooms = \App\Models\ClassRoom::whereHas('disciplines', function ($q) use ($teacherId) {

        $q->where('user_id', $teacherId);

    })->with('disciplines')->get();

    $report = [];

    foreach ($classrooms as $classroom) {

        $disciplineData = [];

        foreach ($classroom->disciplines as $discipline) {

            $evaluations = \App\Models\Evaluation::where(
                    'discipline_id',
                    $discipline->id
                )
                ->where('classroom_id', $classroom->id)
                ->where('unit', $unit)
                ->get();

            if ($evaluations->isEmpty()) {
                continue;
            }

            $students = $classroom->students;

            $grades = \App\Models\Grade::whereIn(
                'evaluation_id',
                $evaluations->pluck('id')
            )->get();

            $disciplineData[] = [

                'discipline' => $discipline,
                'evaluations' => $evaluations,
                'students' => $students,
                'grades' => $grades,

            ];
        }

        if (!empty($disciplineData)) {

            $report[] = [

                'classroom' => $classroom,
                'disciplines' => $disciplineData,

            ];
        }
    }

    return view('grades.full-report', compact(
        'report',
        'unit'
    ));
}
    public function index()
    {
        // $grades = Grade::all();
        // return view('grades.index', compact('grades'));
    }
    public function show(Evaluation $evaluation)
    {
        // 🔹 Alunos da turma da avaliação
        $students = Student::where('classroom_id', $evaluation->classroom_id)
            ->orderBy('name')
            ->get();

        // 🔹 Notas já lançadas dessa avaliação
        $grades = Grade::where('evaluation_id', $evaluation->id)
            ->get();

        return view('grades.show', compact(
            'evaluation',
            'students',
            'grades'
        ));
    }

    public function store(Request $request)
    {
        if (!$request->grades) {
            return back()->with('error', 'Nenhuma nota enviada.');
        }

        foreach ($request->grades as $studentId => $evaluations) {

            foreach ($evaluations as $evaluationId => $value) {

                // 🔥 vazio vira 0
                $value = ($value !== null && $value !== '') ? $value : 0;

                \App\Models\Grade::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'evaluation_id' => $evaluationId
                    ],
                    [
                        'value' => $value
                    ]
                );
            }
        }

        return redirect()->back()->with('success', 'Notas salvas com sucesso!');
    }
    public function getDisciplines($id)
    {
        $classroom = ClassRoom::findOrFail($id);

        $disciplines = $classroom->disciplines()
            ->where('user_id', Auth::id()) // 🔥 FILTRO AQUI
            ->get();

        return response()->json($disciplines);
    }
    /**
     * Display a listing of the resource.
     */

public function getData(Request $request)
{
    $classroomId = $request->classroom_id;
    $disciplineId = $request->discipline_id;
    $unit = $request->unit;

    // Valida se a disciplina pertence ao professor
    $discipline = Discipline::where('id', $disciplineId)
        ->where('user_id', Auth::id())
        ->first();

    if (!$discipline) {
        return response()->json([
            'error' => 'Disciplina inválida.'
        ], 403);
    }

    $classroom = ClassRoom::findOrFail($classroomId);

    // Recupera o vínculo Turma x Disciplina
    $pivot = $classroom
        ->disciplines()
        ->where('disciplines.id', $disciplineId)
        ->first();

    if (!$pivot) {
        return response()->json([
            'error' => 'Disciplina não pertence à turma.'
        ], 404);
    }

    // Alunos
    $students = Student::where('classroom_id', $classroomId)->get();

    // Avaliações
    $evaluations = Evaluation::where([
        'classroom_id' => $classroomId,
        'discipline_id' => $disciplineId,
        'unit' => $unit
    ])->get();

    // Notas
    $grades = Grade::whereIn('evaluation_id', $evaluations->pluck('id'))
        ->whereIn('student_id', $students->pluck('id'))
        ->get();

    return response()->json([
        'students'     => $students,
        'evaluations'  => $evaluations,
        'grades'       => $grades,

        // NOVOS DADOS
        'classroom'    => $classroom,
        'discipline'   => $discipline,
        'status'       => $pivot->pivot->status
    ]);
}
    /**
     * Show the form for creating a new resource.
     */


    /**
     * Store a newly created resource in storage.
     */
    public function create()
    {
        $classrooms = ClassRoom::all();

        return view('grades.create', compact('classrooms'));
    }

    /**
     * Display the specified resource.
     */


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Grade $grade)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Grade $grade)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Grade $grade)
    {
        //
    }
    //   public function data(Request $request)
    // {
    //     $classroomId = $request->classroom_id;
    //     $disciplineId = $request->discipline_id;
    //     $unit = $request->unit;

    //     // 🔥 alunos da turma
    //     $students = \App\Models\Student::where('classroom_id', $classroomId)->get();

    //     // 🔥 avaliações da turma/disciplina/unidade
    //     $evaluations = \App\Models\Evaluation::where([
    //         'classroom_id' => $classroomId,
    //         'discipline_id' => $disciplineId,
    //         'unit' => $unit
    //     ])->get();

    //     // 🔥 NOTAS (AQUI ESTAVA O ERRO PROVAVEL)
    //     $grades = \App\Models\Grade::whereIn('evaluation_id', $evaluations->pluck('id'))
    //         ->whereIn('student_id', $students->pluck('id'))
    //         ->get();
    // dd($grades);
    //     return response()->json([
    //         'students' => $students,
    //         'evaluations' => $evaluations,
    //         'grades' => $grades
    //     ]);
    // }
}
