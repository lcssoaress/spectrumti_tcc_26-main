let todasAsTrilhas = []; // Cache local para busca rápida

document.addEventListener("DOMContentLoaded", () => {
    carregarDadosIniciais();

    // Eventos de Busca e Filtro
    document.getElementById("input-busca").addEventListener("input", aplicarFiltros);
    document.getElementById("select-categoria").addEventListener("change", aplicarFiltros);
});

async function carregarDadosIniciais() {
    try {
        // Busca trilhas e tags simultaneamente
        const [resTrilhas, resTags] = await Promise.all([
            fetch("../backend/trilha_controller.php?action=listar_todas"),
            fetch("../backend/trilha_controller.php?action=listar_tags")
        ]);

        todasAsTrilhas = await resTrilhas.json();
        const tags = await resTags.json();

        popularFiltroTags(tags);
        renderizar(todasAsTrilhas);
    } catch (error) {
        console.error("Erro ao carregar dados:", error);
    }
}

function popularFiltroTags(tags) {
    const select = document.getElementById("select-categoria");
    tags.forEach(tag => {
        const option = document.createElement("option");
        option.value = tag.nome;
        option.textContent = tag.nome;
        select.appendChild(option);
    });
}

function aplicarFiltros() {
    const termo = document.getElementById("input-busca").value.toLowerCase();
    const categoria = document.getElementById("select-categoria").value;

    const filtrados = todasAsTrilhas.filter(trilha => {
        const matchesTermo = trilha.nome.toLowerCase().includes(termo) || 
                             trilha.descricao.toLowerCase().includes(termo);
        const matchesCategoria = (categoria === "todos") || (trilha.nome_tag === categoria);
        
        return matchesTermo && matchesCategoria;
    });

    renderizar(filtrados);
}

// Reutiliza a lógica de criação de cards que você já possui
function renderizar(lista) {
    const container = document.getElementById("grid-todas-trilhas");
    
    if (lista.length === 0) {
        container.innerHTML = "<p>Nenhuma trilha encontrada para os filtros aplicados.</p>";
        return;
    }

    // Aqui usamos a mesma função renderTrilhas que você já tem no dashboard.js
    // ou adaptamos o .map diretamente:
    container.innerHTML = lista.map(trilha => {
        // (A mesma lógica de HTML do card que você já usa no dashboard.js)
        return `
            <div class="card-trilha">
                <div class="card-content">
                    <div class="card-header">
                        <h3>${trilha.nome}</h3>
                    </div>
                    <p class="card-desc">${trilha.descricao}</p>
                    <span class="tag">${trilha.nome_tag ?? "Sem categoria"}</span>
                </div>
                <div class="card-footer">
                    <a class="btn-access" href="trilha_detalhe.html?id=${trilha.id_trilha}">Acessar</a>
                </div>
            </div>`;
    }).join("");
}