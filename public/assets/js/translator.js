/**
 * Portal Puxirum — Sistema de Tradução Bilíngue (Português <-> Wai Wai)
 * Desenvolvido para a inclusão digital e acessibilidade linguística.
 */
document.addEventListener('DOMContentLoaded', () => {
  const LANG_STORAGE_KEY = 'portal_puxirum_lang';
  let currentLang = localStorage.getItem(LANG_STORAGE_KEY) || 'pt';
  
  let translationData = null;
  let translationMap = {};
  let sortedTerms = [];
  let translationRegex = null;
  
  const originalTexts = new WeakMap();
  
  // Elementos do Toggle de Tradução
  const toggleButtons = document.querySelectorAll('[data-translate-btn]');
  
  /**
   * Preserva a capitalização do termo original na tradução correspondente.
   * Suporta palavras em caixa alta total ou primeira letra maiúscula.
   */
  function preserveCase(original, translation) {
    if (!original || !translation) return translation;
    
    // Se todo o original for em maiúsculas (ex: HARDWARE)
    if (original === original.toUpperCase() && original !== original.toLowerCase()) {
      return translation.toUpperCase();
    }
    
    // Se a primeira letra do original for maiúscula (ex: Computador)
    if (original[0] === original[0].toUpperCase() && original[0] !== original[0].toLowerCase()) {
      return translation.charAt(0).toUpperCase() + translation.slice(1);
    }
    
    return translation;
  }
  
  /**
   * Constrói o mapa de mapeamento direto e compila a expressão regular
   * otimizada para busca de termos.
   */
  function buildTranslationMap(vocabulario) {
    translationMap = {};
    const allTerms = new Set();
    
    vocabulario.forEach(item => {
      const waiwai = item.waiwai;
      const rawPortugues = item.portugues;
      if (!waiwai || !rawPortugues) return;
      
      // Divide possíveis alternativas separadas por barras ou vírgulas
      const parts = rawPortugues.split(/[/,;]/);
      parts.forEach(part => {
        const clean = part.trim();
        if (!clean) return;
        
        // Mapeia o termo em minúsculo
        translationMap[clean.toLowerCase()] = waiwai;
        allTerms.add(clean);
        
        // Remove esclarecimentos entre parênteses (ex: "abrir (programa/arquivo)" -> "abrir")
        const stripped = clean.replace(/\s*\([^)]*\)/g, '').trim();
        if (stripped && stripped !== clean) {
          translationMap[stripped.toLowerCase()] = waiwai;
          allTerms.add(stripped);
        }
      });
    });
    
    // Ordena os termos por tamanho decrescente para priorizar expressões longas sobre palavras isoladas
    sortedTerms = Array.from(allTerms).sort((a, b) => b.length - a.length);
    
    // Escapa caracteres especiais de Regex
    const escapeRegExp = (str) => str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const alternations = sortedTerms.map(term => escapeRegExp(term)).join('|');
    
    // Compila a regex usando lookarounds Unicode para garantir limites de palavra com diacríticos (ã, ç, é)
    if (alternations) {
      translationRegex = new RegExp(`(?<![\\p{L}\\p{N}])(${alternations})(?![\\p{L}\\p{N}])`, 'gui');
    }
  }
  
  /**
   * Filtra elementos que não devem ser traduzidos para preservar a usabilidade técnica do site.
   */
  function isTranslatable(node) {
    const parent = node.parentElement;
    if (!parent) return false;
    
    const tagName = parent.tagName.toUpperCase();
    const excludedTags = ['SCRIPT', 'STYLE', 'CODE', 'TEXTAREA', 'INPUT', 'SELECT', 'IFRAME', 'NOSCRIPT', 'OPTION'];
    if (excludedTags.includes(tagName)) return false;
    
    // Exclui barra de acessibilidade, barra de cookies, Vlibras ou elementos marcados explicitamente
    if (parent.closest('.access-toolbar') || 
        parent.closest('.cookie-banner') || 
        parent.closest('[data-no-translate]') || 
        parent.closest('.vlibras-widget')) {
      return false;
    }
    
    return true;
  }
  
  /**
   * Varre o DOM buscando nós de texto e aplica a substituição
   */
  function translateDOM() {
    if (!translationRegex) return;
    
    const walker = document.createTreeWalker(
      document.body,
      NodeFilter.SHOW_TEXT,
      {
        acceptNode: (node) => {
          return isTranslatable(node) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
        }
      }
    );
    
    const nodes = [];
    while (walker.nextNode()) {
      nodes.push(walker.currentNode);
    }
    
    nodes.forEach(node => {
      // Salva o texto original se ainda não foi salvo
      if (!originalTexts.has(node)) {
        originalTexts.set(node, node.nodeValue);
      }
      
      const originalText = originalTexts.get(node);
      const translated = originalText.replace(translationRegex, (match) => {
        const lowerMatch = match.toLowerCase();
        const translation = translationMap[lowerMatch];
        if (translation) {
          return preserveCase(match, translation);
        }
        return match;
      });
      
      node.nodeValue = translated;
    });
  }
  
  /**
   * Restaura o texto original armazenado no WeakMap (evita degradação ou bugs de re-tradução)
   */
  function restoreDOM() {
    const walker = document.createTreeWalker(
      document.body,
      NodeFilter.SHOW_TEXT,
      {
        acceptNode: (node) => {
          return isTranslatable(node) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
        }
      }
    );
    
    const nodes = [];
    while (walker.nextNode()) {
      nodes.push(walker.currentNode);
    }
    
    nodes.forEach(node => {
      if (originalTexts.has(node)) {
        node.nodeValue = originalTexts.get(node);
      }
    });
  }
  
  /**
   * Atualiza visualmente o texto e estado ativo de todos os botões de toggle do site
   */
  function updateButtonsUI(lang) {
    toggleButtons.forEach(btn => {
      const textEl = btn.querySelector('[data-translate-btn-text]');
      
      if (lang === 'waiwai') {
        btn.classList.add('footer__link-btn--active');
        if (textEl) textEl.textContent = 'Português';
        btn.setAttribute('aria-label', 'Traduzir para Português');
      } else {
        btn.classList.remove('footer__link-btn--active');
        if (textEl) textEl.textContent = 'Wai Wai';
        btn.setAttribute('aria-label', 'Traduzir para Wai Wai');
      }
    });
  }
  
  /**
   * Define o idioma ativo na plataforma, realizando download e compilação do JSON se necessário
   */
  async function setLanguage(lang) {
    currentLang = lang;
    localStorage.setItem(LANG_STORAGE_KEY, lang);
    updateButtonsUI(lang);
    
    if (lang === 'waiwai') {
      if (!translationData) {
        try {
          const response = await fetch(window.TRANSLATION_JSON_URL);
          if (!response.ok) throw new Error('Falha ao carregar dicionário de tradução.');
          translationData = await response.json();
          buildTranslationMap(translationData.vocabulario);
        } catch (err) {
          console.error('[Translator] Erro ao carregar dicionário de tradução:', err);
          // Reverte o estado em caso de falha de conexão ou leitura
          currentLang = 'pt';
          localStorage.setItem(LANG_STORAGE_KEY, 'pt');
          updateButtonsUI('pt');
          return;
        }
      }
      translateDOM();
    } else {
      restoreDOM();
    }
  }
  
  // Registra eventos de clique nos botões
  toggleButtons.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const nextLang = currentLang === 'pt' ? 'waiwai' : 'pt';
      setLanguage(nextLang);
    });
  });
  
  // Inicialização automática se o idioma salvo for o Wai Wai
  if (currentLang === 'waiwai') {
    setLanguage('waiwai');
  }
});
