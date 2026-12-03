                <script src="assets/confirmacao.js" defer></script>
                <script src="assets/cadastro.js" defer></script>
                <div class="record-screen">
                    <section class="surface form-panel entry-panel record-panel">
                        <header class="record-header">
                            <span class="record-icon" aria-hidden="true"><span class="icon icon-students"></span></span>
                            <h1>Cadastrar aluno</h1>
                            <p>Revise os dados e tente novamente.</p>
                        </header>
                        <p class="feedback error" role="alert"><?php echo escaparHtml($mensagem); ?></p>
                        <form action="cadastrar.php" method="post" data-confirmar="Cadastrar aluno?" data-botao="Salvar aluno" data-descricao="Confira os dados antes de criar o cadastro.">
                            <div class="entry-fields">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="nome">Nome completo</label>
                                        <input class="form-control" id="nome" name="nome" autocomplete="name" value="<?php echo escaparHtml($valores['nome']); ?>" required>
                                    </div>
                                    <div class="col-md-6 entry-age">
                                        <label class="form-label" for="idade">Idade</label>
                                        <input class="form-control" id="idade" name="idade" type="number" min="1" step="1" value="<?php echo escaparHtml($valores['idade']); ?>" required>
                                    </div>
                                    <div class="col-md-6 entry-email">
                                        <label class="form-label" for="email">E-mail</label>
                                        <input class="form-control" id="email" name="email" type="email" autocomplete="email" value="<?php echo escaparHtml($valores['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 entry-city">
                                        <label class="form-label" for="cidade">Cidade</label>
                                        <input class="form-control" id="cidade" name="cidade" autocomplete="address-level2" value="<?php echo escaparHtml($valores['cidade']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="form-actions">
                                <a class="btn btn-outline-secondary" href="alunos.html">Cancelar</a>
                                <button class="btn btn-primary" type="submit">Revisar cadastro</button>
                            </div>
                        </form>
                    </section>
                </div>
