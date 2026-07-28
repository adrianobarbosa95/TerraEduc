@extends('layouts.main')

@section('content')
    <div class="container mt-4">

        <h4 class="mb-4">Lançamento de Notas</h4>

        {{-- FILTROS --}}
        <div class="row mb-3">

            <div class="col-md-4">
                <label>Turma</label>
                <select id="classroom" class="form-control">
                    <option value="">Selecione</option>
                    @foreach ($classrooms as $c)
                        <option value="{{ $c->id }}" data-period="{{ $c->period }}">
                            {{ $c->name }} ({{ $c->year }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label>Disciplina</label>
                <select id="discipline" class="form-control"></select>
            </div>

            <div class="col-md-2">
                <label>Unidade</label>
                <select id="unit" class="form-control">
                    <option value="1">1</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" onclick="loadTable()">Carregar</button>
            </div>

        </div>

        {{-- 🔥 CABEÇALHO --}}
        <div id="info-header" class="mb-3"></div>

        <form method="POST" action="{{ route('grades.store') }}">
            @csrf

            <input type="hidden" name="classroom_id" id="classroom_id">
            <input type="hidden" name="discipline_id" id="discipline_id">
            <input type="hidden" name="unit" id="unit_hidden">

            <div id="table-container"></div>

            <div class="mt-3 d-flex gap-2">
                <button type="button" class="btn btn-success" id="saveBtn" style="display:none;" onclick="confirmSave()">
                    💾 Salvar Notas
                </button>

                <button type="button" class="btn btn-secondary" onclick="printTable()">
                    🖨️ Imprimir
                </button>

                <button type="button" class="btn btn-success" onclick="exportExcel()">
                    📊 Exportar Excel
                </button>
                <a href="{{ route('gradesfullreport') }}" target="_blank" class="btn btn-dark">
                    🖨️ Relatório Geral
                </a>
                <!-- Botões Novos -->
                <button type="button" class="btn btn-danger" id="closeBtn" style="display:none;"
                    onclick="closeDiscipline()">
                    🔒 Encerrar
                </button>

                <button type="button" class="btn btn-warning" id="reopenBtn" style="display:none;"
                    onclick="reopenDiscipline()">
                    🔓 Reabrir
                </button>
            </div>

        </form>

    </div>

    {{-- ESTILOS --}}
    <style>
        #table-container table tbody tr {
            transition: all 0.15s ease;
        }

        #table-container table tbody tr:hover {
            background: #f8f9fa;
        }

        #table-container table tbody tr:focus-within {
            background: #e8f0fe !important;
            box-shadow: inset 4px 0 0 #0d6efd;
        }

        #table-container table tbody tr:focus-within td {
            background: transparent !important;
        }

        .grade-input:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        .total-aprovado {
            background: #d1e7dd !important;
            color: #0f5132;
            font-weight: bold;
        }

        .total-reprovado {
            background: #f8d7da !important;
            color: #842029;
            font-weight: bold;
        }

        .total-recuperacao {
            background: #fff3cd !important;
            color: #664d03;
            font-weight: bold;
        }
    </style>

    {{-- SCRIPTS --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // ===============================
        // COMPORTAMENTOS DOS INPUTS
        // ===============================

        // Previne alteração de valor ao rolar o scroll do mouse
        document.addEventListener('wheel', function(e) {
            if (document.activeElement.classList.contains('grade-input')) {
                document.activeElement.blur();
            }
        }, {
            passive: true
        });

        // Limpa o zero automaticamente ao focar
        document.addEventListener('focusin', function(e) {
            if (!e.target.classList.contains('grade-input')) return;
            const input = e.target;
            if (input.value == "0" || input.value == "0.0") {
                input.value = "";
            }
        });

        // Navegação por teclado (Setas e Enter)
        document.addEventListener('keydown', function(e) {
            if (!e.target.classList.contains('grade-input')) return;

            const input = e.target;
            const td = input.closest('td');
            const tr = td.closest('tr');
            const tbody = tr.closest('tbody');

            const tds = Array.from(tr.querySelectorAll('td'));
            const cellIndex = tds.indexOf(td);

            const trs = Array.from(tbody.querySelectorAll('tr'));
            const rowIndex = trs.indexOf(tr);

            let targetInput = null;

            if (e.key === 'ArrowRight' || e.key === 'Enter') {
                e.preventDefault();
                let nextTd = tds[cellIndex + 1];
                if (nextTd) targetInput = nextTd.querySelector('.grade-input');
                // Se não houver próximo na linha, vai para o primeiro da próxima linha (Enter)
                if (!targetInput && e.key === 'Enter' && trs[rowIndex + 1]) {
                    targetInput = trs[rowIndex + 1].querySelector('.grade-input');
                }
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                let prevTd = tds[cellIndex - 1];
                if (prevTd) targetInput = prevTd.querySelector('.grade-input');
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                let nextRow = trs[rowIndex + 1];
                if (nextRow) targetInput = nextRow.querySelectorAll('td')[cellIndex]?.querySelector('.grade-input');
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                let prevRow = trs[rowIndex - 1];
                if (prevRow) targetInput = prevRow.querySelectorAll('td')[cellIndex]?.querySelector('.grade-input');
            }

            if (targetInput) {
                targetInput.focus();
                targetInput.select();
            }
        });

        // ===============================
        // CARREGAR DISCIPLINAS
        // ===============================
        document.getElementById('classroom').addEventListener('change', function() {
            const classroomId = this.value;
            const disciplineSelect = document.getElementById('discipline');

            disciplineSelect.innerHTML = '<option value="">Selecione</option>';

            if (!classroomId) return;

            disciplineSelect.innerHTML = '<option>Carregando...</option>';

            fetch(`/classrooms/${classroomId}/disciplines`)
                .then(res => res.json())
                .then(data => {
                    let options = '<option value="">Selecione</option>';
                    data.forEach(d => {
                        options += `<option value="${d.id}">${d.name}</option>`;
                    });
                    disciplineSelect.innerHTML = options;
                })
                .catch(() => {
                    disciplineSelect.innerHTML = '<option>Erro ao carregar</option>';
                    Swal.fire('Erro!', 'Não foi possível carregar disciplinas.', 'error');
                });
        });

        // ===============================
        // CARREGAR TABELA + CABEÇALHO
        // ===============================
        function loadTable() {
            const classroomSelect = document.getElementById('classroom');
            const disciplineSelect = document.getElementById('discipline');
            const unit = document.getElementById('unit').value;

            const classroom = classroomSelect.value;
            const discipline = disciplineSelect.value;

            if (!classroom || !discipline || !unit) {
                Swal.fire('Atenção', 'Preencha turma, disciplina e unidade.', 'warning');
                return;
            }

            document.getElementById('classroom_id').value = classroom;
            document.getElementById('discipline_id').value = discipline;
            document.getElementById('unit_hidden').value = unit;

            const classroomText = classroomSelect.options[classroomSelect.selectedIndex].text;
            const disciplineText = disciplineSelect.options[disciplineSelect.selectedIndex].text;
            const period = classroomSelect.options[classroomSelect.selectedIndex].getAttribute('data-period') || '-';
            const year = new Date().getFullYear();

            // 🔥 HEADER
            document.getElementById('info-header').innerHTML = `
                <div class="card shadow-sm">
                    <div class="card-body">
                        <strong>Turma:</strong> ${classroomText} |
                        <strong>Disciplina:</strong> ${disciplineText} |
                        <strong>Unidade:</strong> ${unit} |
                        <strong>Ano:</strong> ${year} |
                        <strong>Período:</strong> ${period} 
                        <strong><br>Professor:</strong> {{ auth()->user()->name }}
                    </div>
                </div>
            `;

            fetch(`/grades/data?classroom_id=${classroom}&discipline_id=${discipline}&unit=${unit}`)
                .then(res => res.json())
                .then(data => {
                    const students = data.students;
                    const evaluations = data.evaluations;
                    const grades = data.grades || [];
                    
                    // 🔥 Aqui está o segredo: lendo o SEU status que já vem do pivot!
                    // Verifique se a palavra no seu banco é "encerrada", "fechado", "0", etc e ajuste se necessário.
                    const isClosed = (data.status === 'ENCERRADA' || data.status === 'encerrada'); 

                    // 🔥 CONTROLE DOS BOTÕES
                    if (isClosed) {
                        document.getElementById('closeBtn').style.display = 'none';
                        document.getElementById('reopenBtn').style.display = 'block';
                        document.getElementById('saveBtn').style.display = 'none'; // Esconde o salvar
                    } else {
                        document.getElementById('closeBtn').style.display = 'block';
                        document.getElementById('reopenBtn').style.display = 'none';
                        document.getElementById('saveBtn').style.display = 'block'; // Mostra o salvar
                    }

                    let html = `<table class="table table-bordered mt-3">
                                <thead>
                                    <tr>
                                        <th>Aluno</th>`;

                    evaluations.forEach(ev => {
                        html += `<th>${ev.name} (${ev.value})</th>`;
                    });

                    html += `<th>Total</th></tr></thead><tbody>`;

                    students.forEach(st => {
                        let total = 0;
                        html += `<tr><td>${st.name}</td>`;

                        evaluations.forEach(ev => {
                            const grade = grades.find(g =>
                                g.student_id == st.id &&
                                g.evaluation_id == ev.id
                            );

                            const value = grade ? grade.value : 0;
                            total += parseFloat(value);
                            
                            // 🔥 Bloqueia o input se estiver encerrado e deixa cinza
                          //  const inputState = isClosed ? 'readonly style="background: #e9ecef;"' : '';
                            // 🔥 Se estiver encerrada, além de readonly, adicionamos classes visuais de bloqueio
const inputState = isClosed ? 'readonly disabled style="background: #e9ecef; cursor: not-allowed;"' : '';

                            html += `
                            <td>
                                <input type="number"
                                       step="0.1"
                                       min="0"
                                       name="grades[${st.id}][${ev.id}]"
                                       class="form-control grade-input"
                                       value="${value}"
                                       ${inputState}
                                       oninput="calcRow(this)">
                            </td>`;
                        });

                        let totalClass = '';
                        if (total >= 5) {
                            totalClass = 'total-aprovado';
                        } else if (total >= 3) {
                            totalClass = 'total-recuperacao';
                        } else {
                            totalClass = 'total-reprovado';
                        }

                        html += `<td class="total ${totalClass}">${total.toFixed(1)}</td></tr>`;
                    });

                    html += `</tbody></table>`;

                    document.getElementById('table-container').innerHTML = html;
                })
                .catch(err => {
                    Swal.fire('Erro!', 'Ocorreu um erro ao carregar os dados.', 'error');
                    console.error(err);
                });
        }

        // ===============================
        // SOMA E ATUALIZAÇÃO DE CORES
        // ===============================
        function calcRow(input) {
            const row = input.closest('tr');
            const inputs = row.querySelectorAll('.grade-input');

            let total = 0;
            inputs.forEach(i => {
                total += parseFloat(i.value || 0);
            });

            const totalCell = row.querySelector('.total');
            totalCell.innerText = total.toFixed(1);

            // remove classes antigas
            totalCell.classList.remove('total-aprovado', 'total-recuperacao', 'total-reprovado');

            // adiciona nova classe
            if (total >= 5) {
                totalCell.classList.add('total-aprovado');
            } else if (total >= 3) {
                totalCell.classList.add('total-recuperacao');
            } else {
                totalCell.classList.add('total-reprovado');
            }
        }

        // ===============================
        // CONFIRMAR SENHA PARA SALVAR
        // ===============================
        function confirmSave() {
            Swal.fire({
                title: 'Digite sua senha',
                input: 'password',
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar',
                preConfirm: (password) => {
                    return fetch("{{ route('check.password') }}", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({
                                password
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.valid) throw new Error('Senha incorreta');
                        })
                        .catch(err => {
                            Swal.showValidationMessage(err.message);
                        });
                }
            }).then(result => {
                if (result.isConfirmed) {
                    document.querySelector('form').submit();
                }
            });
        }

        // ===============================
        // IMPRIMIR COM CABEÇALHO
        // ===============================
        function printTable() {
            const table = document.querySelector("#table-container table");
            const header = document.getElementById('info-header').innerText;

            if (!table) {
                Swal.fire('Atenção', 'Carregue a tabela primeiro.', 'warning');
                return;
            }

            let clone = table.cloneNode(true);

            // Transforma inputs em texto puro para impressão
            clone.querySelectorAll('input').forEach(input => {
                input.parentElement.innerHTML = input.value || '0';
            });

            const win = window.open('', '', 'width=1000,height=800');

            win.document.write(`
                <html>
                <head>
                    <meta charset="UTF-8">
                    <title>Relatório de Notas</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        .title { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 5px; }
                        .subtitle { text-align: center; font-size: 14px; margin-bottom: 20px; }
                        .info { font-size: 13px; margin-bottom: 15px; }
                        table { width: 100%; border-collapse: collapse; font-size: 12px; }
                        th { background: #222; color: #fff; padding: 6px; }
                        td { border: 1px solid #999; padding: 5px; text-align: center; }
                        tr:nth-child(even) { background: #f5f5f5; }
                        .footer { margin-top: 30px; font-size: 12px; text-align: right; }
                        .total-aprovado { background: #d1e7dd !important; color: #0f5132; font-weight: bold; }
                        .total-reprovado { background: #f8d7da !important; color: #842029; font-weight: bold; }
                        .total-recuperacao { background: #fff3cd !important; color: #664d03; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <div class="title">Diário de Notas</div>
                    <div class="subtitle">Relatório Acadêmico</div>
                    <div class="info">${header}</div>
                    ${clone.outerHTML}
                    <div class="footer">Gerado em: ${new Date().toLocaleDateString()}</div>
                </body>
                </html>
            `);

            win.document.close();
            // Pequeno delay para garantir que os estilos renderizem antes da janela de impressão abrir
            setTimeout(() => {
                win.print();
            }, 250);
        }

        // ===============================
        // EXPORTAR EXCEL COM CABEÇALHO
        // ===============================
        function exportExcel() {
            const table = document.querySelector("#table-container table");
            const header = document.getElementById('info-header').innerText;

            if (!table) {
                Swal.fire('Atenção', 'Carregue a tabela primeiro.', 'warning');
                return;
            }

            let clone = table.cloneNode(true);

            // Transforma inputs em texto puro para o Excel
            clone.querySelectorAll('input').forEach(input => {
                input.parentElement.innerHTML = input.value || '0';
            });

            let html = `
                <meta charset="UTF-8">
                <table border="0">
                    <tr>
                        <td colspan="10" style="font-size:16px; font-weight:bold;">Diário de Notas</td>
                    </tr>
                    <tr>
                        <td colspan="10">${header}</td>
                    </tr>
                    <tr><td colspan="10"></td></tr>
                </table>
                ${clone.outerHTML}
            `;

            // BOM UTF-8 para resolver acentuação no Excel
            let blob = new Blob(["\ufeff", html], {
                type: "application/vnd.ms-excel;charset=utf-8;"
            });

            let url = URL.createObjectURL(blob);
            let link = document.createElement('a');
            link.href = url;
            link.download = 'diario_notas.xls';
            link.click();
        }


        // ===============================
        // ENCERRAR DISCIPLINA
        // ===============================
        function closeDiscipline() {
            const classroom = document.getElementById('classroom_id').value;
            const discipline = document.getElementById('discipline_id').value;
            const unit = document.getElementById('unit_hidden').value;

            Swal.fire({
                title: 'Tem certeza?',
                text: "Após encerrar, as notas não poderão ser alteradas sem reabrir a disciplina!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, encerrar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {

                    // 🔥 URL corrigida para o formato das suas rotas
                    fetch(`/classrooms/${classroom}/disciplines/${discipline}/close`, {
                            method: 'POST',
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({
                                unit: unit
                            }) // Enviando a unidade caso seu controller precise
                        })
                        .then(async res => {
                            if (!res.ok) throw new Error('Erro ao processar a requisição.');
                            return res.json();
                        })
                        .then(data => {
                            Swal.fire('Encerrado!', 'A disciplina foi encerrada com sucesso.', 'success');
                            loadTable(); // Recarrega para travar os inputs, se houver lógica visual
                        })
                        .catch(error => {
                            Swal.fire('Erro!', 'Não foi possível encerrar a disciplina.', 'error');
                        });
                }
            });
        }

        // ===============================
        // REABRIR DISCIPLINA
        // ===============================
        function reopenDiscipline() {
            const classroom = document.getElementById('classroom_id').value;
            const discipline = document.getElementById('discipline_id').value;
            const unit = document.getElementById('unit_hidden').value;

            Swal.fire({
                title: 'Reabrir lançamento?',
                text: "Isso permitirá que as notas sejam editadas novamente.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#f39c12',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sim, reabrir!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {

                    // 🔥 URL corrigida para o formato das suas rotas
                    fetch(`/classrooms/${classroom}/disciplines/${discipline}/open`, {
                            method: 'POST',
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({
                                unit: unit
                            })
                        })
                        .then(async res => {
                            if (!res.ok) throw new Error('Erro ao processar a requisição.');
                            return res.json();
                        })
                        .then(data => {
                            Swal.fire('Reaberto!', 'A disciplina está aberta para edições.', 'success');
                            loadTable();
                        })
                        .catch(error => {
                            Swal.fire('Erro!', 'Não foi possível reabrir a disciplina.', 'error');
                        });
                }
            });
        }
    </script>
@endsection
