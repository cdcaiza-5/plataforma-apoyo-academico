# Genera los documentos (pdflatex) y, a pedido, los diagramas (PlantUML -> SVG -> PDF).
#   make            ERS e informe, con los diagramas PDF que ya están en el repositorio
#   make ers        solo la ERS
#   make informe    solo el informe
#   make diagramas  vuelve a dibujar los diagramas desde los .puml (necesita plantuml y rsvg-convert)
#   make limpiar    borra archivos auxiliares de LaTeX y los SVG intermedios
#
# Los diagramas no se redibujan solos: después de clonar, git deja fechas de archivo
# arbitrarias y make los redibujaría al azar. Tras editar un .puml, ejecutar
# «make diagramas» y confirmar los PDF junto con el .puml.

DIAGRAMAS := $(wildcard diagramas/*.pdf)
LATEX := pdflatex -interaction=nonstopmode -halt-on-error

ERS := ers/ERS_Caiza_Frias_Medina.pdf
INFORME := informe/Informe_Caiza_Frias_Medina.pdf

.PHONY: all ers informe diagramas limpiar

all: $(ERS) $(INFORME)
ers: $(ERS)
informe: $(INFORME)

# La fecha interna de cada PDF es la del último commit de su fuente, para que
# volver a dibujar sin cambios produzca exactamente los mismos bytes.
diagramas:
	@for f in diagramas/*.puml; do \
	  echo "$$f"; \
	  plantuml -tsvg "$$f" || exit 1; \
	  fecha=$$(git log -1 --format=%ct -- "$$f" diagramas/estilo.iuml 2>/dev/null); \
	  SOURCE_DATE_EPOCH=$${fecha:-0} rsvg-convert -f pdf -o "$${f%.puml}.pdf" "$${f%.puml}.svg" || exit 1; \
	done

# Tres pasadas: índice, referencias cruzadas y «Página X de Y».
$(ERS): ers/*.tex $(DIAGRAMAS)
	cd ers && for i in 1 2 3; do $(LATEX) $(notdir $(basename $@)).tex > /dev/null || { tail -30 $(notdir $(basename $@)).log; exit 1; }; done

$(INFORME): informe/*.tex $(DIAGRAMAS)
	cd informe && for i in 1 2 3; do $(LATEX) $(notdir $(basename $@)).tex > /dev/null || { tail -30 $(notdir $(basename $@)).log; exit 1; }; done

limpiar:
	rm -f */*.aux */*.log */*.out */*.toc */*.lof */*.lot diagramas/*.svg
