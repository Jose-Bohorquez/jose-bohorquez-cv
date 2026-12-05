/* cv-tools: exportación PDF con jspdf + html2canvas */

document.addEventListener('DOMContentLoaded', function() {
  const btn = document.querySelector('[data-export]');
  if (!btn) return;

  const mode = document.documentElement.getAttribute('data-cv-mode') || 'a4';
  const perfil = document.documentElement.getAttribute('data-cv-perfil') || 'cv';

  btn.textContent = mode === 'full' ? '📥 Descargar PDF' : '🖨️ Imprimir';

  btn.addEventListener('click', function(e) {
    e.preventDefault();

    if (mode === 'a4') {
      // Modo A4: usa window.print() nativo
      window.print();
    } else if (mode === 'full') {
      // Modo full: genera PDF de una sola hoja con html2canvas
      exportPDF(perfil);
    }
  });

  // Auto-export si ?export=1
  if (new URLSearchParams(window.location.search).has('export')) {
    setTimeout(() => btn.click(), 500);
  }
});

function exportPDF(perfil) {
  alert('Exportación PDF requiere jspdf y html2canvas. Usa window.print() en su lugar o descarga los archivos.');
}
