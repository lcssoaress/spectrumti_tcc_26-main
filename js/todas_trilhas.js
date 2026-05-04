let todasAsTrilhas = [];

document.addEventListener("DOMContentLoaded", () => {
    // 1. Inicialização de interface e dados
    verificarSessao();
    carregarDados();

    // 2. Ouvintes de eventos para busca e filtro
    document.getElementById("input-busca").addEventListener("input", aplicarFiltros);
    document.getElementById("select-categoria").addEventListener("change", aplicarFiltros);

    // 3. Gerenciamento do Menu Dropdown do Usuário
    const userIcon = document.getElementById('user-icon');
    const userDropdown = document.getElementById('user-dropdown');

    if (userIcon && userDropdown) {
        userIcon.addEventListener('click', (e) => {
            e.stopPropagation();
            const isVisible = userDropdown.style.display === 'block';
            userDropdown.style.display = isVisible ? 'none' : 'block';
        });

        document.addEventListener('click', () => {
            userDropdown.style.display = 'none';
        });
    }
});

/**
 * Busca informações do usuário logado para exibir no Header
 */
function verificarSessao() {
    fetch("../backend/check_session.php")
        .then(res => res.json())
        .then(data => {
            if (data.loggedIn) {
                // Prioriza apelido, fallback para primeiro nome
                const nomeDisplay = data.user.apelido || data.user.nome.split(" ")[0];
                const elName = document.getElementById("user-name");
                if (elName) elName.innerText = nomeDisplay;
            }
        })
        .catch(err => console.error("Erro ao validar sessão:", err));
}

/**
 * Carrega as trilhas e as categorias (tags) do servidor
 */
async function carregarDados() {
    try {
        const [resTrilhas, resTags] = await Promise.all([
            fetch("../backend/trilha_controller.php?action=listar_todas"),
            fetch("../backend/trilha_controller.php?action=listar_tags")
        ]);

        todasAsTrilhas = await resTrilhas.json();
        const tags = await resTags.json();

        popularFiltroTags(tags);
        renderizar(todasAsTrilhas);
    } catch (error) {
        console.error("Erro ao carregar dados do servidor:", error);
    }
}

/**
 * Preenche o select de categorias dinamicamente
 */
function popularFiltroTags(tags) {
    const select = document.getElementById("select-categoria");
    if (!select) return;

    tags.forEach(tag => {
        const option = document.createElement("option");
        option.value = tag.nome;
        option.textContent = tag.nome;
        select.appendChild(option);
    });
}

/**
 * Filtra a lista global baseada no texto digitado e categoria selecionada
 */
function aplicarFiltros() {
    const termo = document.getElementById("input-busca").value.toLowerCase();
    const categoria = document.getElementById("select-categoria").value;

    const filtrados = todasAsTrilhas.filter(trilha => {
        // O backend já envia apenas status = 1, mas mantemos a validação por segurança
        const estaAtivo = (trilha.status == 1 || trilha.status === undefined);
        
        const matchesTermo = trilha.nome.toLowerCase().includes(termo) || 
                             trilha.descricao.toLowerCase().includes(termo);
                             
        const matchesCategoria = (categoria === "todos") || (trilha.nome_tag === categoria);
        
        return estaAtivo && matchesTermo && matchesCategoria;
    });

    renderizar(filtrados);
}

/**
 * Converte minutos em formato legível (Ex: 130 -> 2h 10m)
 */
function formatarDuracao(minutos) {
    const m = parseInt(minutos) || 0;
    const h = Math.floor(m / 60);
    const restoMins = m % 60;
    
    if (h === 0) return `${restoMins}m`;
    return restoMins === 0 ? `${h}h` : `${h}h ${restoMins}m`;
}

/**
 * Gera o HTML dos cards e insere no grid
 */
function renderizar(lista) {
    const container = document.getElementById("grid-todas-trilhas");
    if (!container) return;
    
    if (lista.length === 0) {
        container.innerHTML = `<p style="color: #ccc; grid-column: 1/-1; text-align: center; margin-top: 50px;">
                                Nenhuma trilha ativa encontrada para esta busca.
                               </p>`;
        return;
    }

    container.innerHTML = lista.map(trilha => {
        const duracao = formatarDuracao(trilha.total_duracao);
        
        return `
            <div class="card-trilha">
                <div class="card-content">
                    <div class="card-header">
                        <h3>${trilha.nome}</h3>
                    </div>
                    
                    <p class="card-desc">${trilha.descricao || 'Sem descrição disponível.'}</p>
                    
                    <span class="tag">${trilha.nome_tag || "Geral"}</span>
                    
                    <div class="card-info-row" style="display:flex; justify-content:space-between; font-size:12px; margin-top:10px; color: #aaa;">
                        <span><i class="icon-aula"></i> Aulas: ${trilha.total_aulas || 0}</span>
                        <span><i class="icon-time"></i> Duração: ${duracao}</span>
                    </div>
                </div>
                
                <div class="card-footer" style="margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 10px;">
                    <a class="btn-access" href="trilha_detalhe.html?id=${trilha.id_trilha}" 
                       style="display: block; text-align: center; background: #00bfff; color: #000; text-decoration: none; font-weight: bold; padding: 8px; border-radius: 5px;">
                        Acessar Trilha
                    </a>
                </div>
            </div>`;
    }).join("");
}