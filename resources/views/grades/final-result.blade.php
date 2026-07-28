@extends('layouts.main')

@section('content')

<style>

body{
    background:#f4f6f9;
}

.page-title{
    font-size:28px;
    font-weight:700;
    color:#1e293b;
}

.page-subtitle{
    color:#64748b;
    margin-bottom:25px;
}

.card-report{

    border:none;
    border-radius:18px;
    box-shadow:0 2px 10px rgba(0,0,0,.06);

}

.resume-card{

    border:none;
    border-radius:15px;
    color:#fff;
    padding:20px;
    text-align:center;
    display:none;

}

.resume-card h2{

    margin:0;
    font-weight:bold;

}

.resume-card p{

    margin:0;
    opacity:.9;

}

.bg-approved{

    background:#16a34a;

}

.bg-recovery{

    background:#d97706;

}

.bg-total{

    background:#2563eb;

}

.bg-rate{

    background:#7c3aed;

}

.table-report{

    font-size:14px;

}

.table-report th{

    background:#0f172a;
    color:#fff;
    text-align:center;
    vertical-align:middle;

}

.table-report td{

    vertical-align:middle;

}

.badge-approved{

    background:#16a34a;

}

.badge-recovery{

    background:#f59e0b;
    color:#000;

}

#result-area{

    display:none;

}

.loader{

    display:none;
    text-align:center;
    padding:50px;

}

.spinner-border{

    width:3rem;
    height:3rem;

}

</style>

<div class="container py-4">

    <div class="mb-4">

        <div class="page-title">

            Resultado Final

        </div>

        <div class="page-subtitle">

            Consulte automaticamente os alunos aprovados e em recuperação.

        </div>

    </div>

    <div class="card card-report mb-4">

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">

                    <label class="form-label">

                        Turma

                    </label>

                    <select
                        class="form-select"
                        id="classroom">

                        <option value="">

                            Selecione

                        </option>

                        @foreach($classrooms as $classroom)

                            <option
                                value="{{ $classroom->id }}">

                                {{ $classroom->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-md-3">

                    <label class="form-label">

                        Disciplina

                    </label>

                    <select
                        class="form-select"
                        id="discipline">

                        <option value="">

                            Selecione uma turma

                        </option>

                    </select>

                </div>

                <div class="col-md-2">

                    <label class="form-label">

                        Situação

                    </label>

                    <select
                        class="form-select"
                        id="status">

                        <option value="">

                            Todas

                        </option>

                        <option value="approved">

                            Aprovados

                        </option>

                        <option value="recovery">

                            Recuperação

                        </option>

                    </select>

                </div>

                <div class="col-md-2 d-flex align-items-end">

                    <div class="form-check">

                        <input

                            class="form-check-input"

                            type="checkbox"

                            id="show_grades">

                        <label

                            class="form-check-label">

                            Mostrar notas

                        </label>

                    </div>

                </div>

                <div class="col-md-2 d-grid">

                    <button

                        class="btn btn-primary"

                        id="btnSearch">

                        Pesquisar

                    </button>

                </div>

            </div>

        </div>

    </div>

    <div class="loader">

        <div class="spinner-border text-primary"></div>

        <div class="mt-3">

            Carregando...

        </div>

    </div>

    <div id="result-area">

        <div class="row mb-4">

            <div class="col-md-3">

                <div class="resume-card bg-total">

                    <p>Total de alunos</p>

                    <h2 id="totalStudents">

                        0

                    </h2>

                </div>

            </div>

            <div class="col-md-3">

                <div class="resume-card bg-approved">

                    <p>Aprovados</p>

                    <h2 id="approvedStudents">

                        0

                    </h2>

                </div>

            </div>

            <div class="col-md-3">

                <div class="resume-card bg-recovery">

                    <p>Recuperação</p>

                    <h2 id="recoveryStudents">

                        0

                    </h2>

                </div>

            </div>

            <div class="col-md-3">

                <div class="resume-card bg-rate">

                    <p>% Aprovação</p>

                    <h2 id="approvalRate">

                        0%

                    </h2>

                </div>

            </div>

        </div>

        <div class="card card-report">

            <div class="card-body">

                <div id="tableArea">

                </div>

            </div>

        </div>

    </div>

</div>
@endsection
<script>

$(document).ready(function () {

    /*
    |--------------------------------------------------------------------------
    | CARREGA DISCIPLINAS
    |--------------------------------------------------------------------------
    */

document.getElementById('classroom').addEventListener('change', function () {

    const classroomId = this.value;

    const disciplineSelect = document.getElementById('discipline');

    disciplineSelect.innerHTML =
        '<option value="">Selecione</option>';

    if (!classroomId) return;

    disciplineSelect.innerHTML =
        '<option>Carregando...</option>';

    fetch(`/classrooms/${classroomId}/disciplines`)
        .then(res => res.json())
        .then(data => {

            let options =
                '<option value="">Selecione</option>';

            data.forEach(d => {

                options +=
                    `<option value="${d.id}">
                        ${d.name}
                    </option>`;

            });

            disciplineSelect.innerHTML = options;

        })
        .catch(() => {

            disciplineSelect.innerHTML =
                '<option>Erro ao carregar</option>';

        });

});


    /*
    |--------------------------------------------------------------------------
    | PESQUISAR
    |--------------------------------------------------------------------------
    */

    $('#btnSearch').click(function () {

        let classroom =
            $('#classroom').val();

        let discipline =
            $('#discipline').val();

        if (classroom == '') {

            alert('Selecione a turma.');

            return;

        }

        if (discipline == '') {

            alert('Selecione a disciplina.');

            return;

        }

        $('.loader').show();

        $('#result-area').hide();

        $.ajax({

            url: "{{ route('grades.final-result.load') }}",

            method: "GET",

            data: {

                classroom_id: classroom,

                discipline_id: discipline,

                status: $('#status').val(),

                show_grades: $('#show_grades').is(':checked')

            },

            success: function (response) {

                $('.loader').hide();

                $('#result-area').show();

                buildResume(response);

                buildTable(response);

            },

            error: function () {

                $('.loader').hide();

                alert('Erro ao carregar.');

            }

        });

    });

});



/*
|--------------------------------------------------------------------------
| RESUMO
|--------------------------------------------------------------------------
*/

function buildResume(response){

    $('.resume-card').show();

    $('#totalStudents').html(
        response.resume.total
    );

    $('#approvedStudents').html(
        response.resume.approved
    );

    $('#recoveryStudents').html(
        response.resume.recovery
    );

    $('#approvalRate').html(
        response.resume.approval_rate + '%'
    );

}



/*
|--------------------------------------------------------------------------
| TABELA
|--------------------------------------------------------------------------
*/

function buildTable(response) {

    let html = '';

    html += '<div class="mb-4">';

    html += '<h4><strong>Turma:</strong> ' + response.classroom.name + '</h4>';

    html += '<h6><strong>Disciplina:</strong> ' + response.discipline.name + '</h6>';

    html += '</div>';

    html += '<div class="table-responsive">';

    html += '<table class="table table-bordered table-hover table-report">';

    html += '<thead>';

    html += '<tr>';

    html += '<th style="width:60px">#</th>';

    html += '<th>Aluno</th>';

    if(response.show_grades){

        for(let i = 1; i <= response.units; i++){

            html += '<th>U' + i + '</th>';

        }

        html += '<th>Média</th>';

    }

    html += '<th>Situação</th>';

    html += '</tr>';

    html += '</thead>';

    html += '<tbody>';

    if(response.students.length == 0){

        html += '<tr>';

        html += '<td colspan="20" class="text-center">';

        html += 'Nenhum aluno encontrado.';

        html += '</td>';

        html += '</tr>';

    }

    response.students.forEach(function(item,index){

        html += '<tr>';

        html += '<td class="text-center">';

        html += index + 1;

        html += '</td>';

        html += '<td>';

        html += item.student.name;

        html += '</td>';

        if(response.show_grades){

            for(let i = 1; i <= response.units; i++){

                html += '<td class="text-center">';

                html += item.grades[i].toFixed(1);

                html += '</td>';

            }

            html += '<td class="text-center fw-bold">';

            html += item.average.toFixed(1);

            html += '</td>';

        }

        html += '<td class="text-center">';

        if(item.status == 'Aprovado'){

            html += '<span class="badge badge-approved">';

            html += 'Aprovado';

            html += '</span>';

        }else{

            html += '<span class="badge badge-recovery">';

            html += 'Recuperação';

            html += '</span>';

        }

        html += '</td>';

        html += '</tr>';

    });

    html += '</tbody>';

    html += '</table>';

    html += '</div>';

    $('#tableArea').html(html);

}
</script>