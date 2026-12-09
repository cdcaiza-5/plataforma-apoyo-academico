# Genera los diagramas (PlantUML -> SVG -> PDF) y los documentos (pdflatex).
#   make            todo
#   make ers        solo la ERS
#   make informe    solo el informe
#   make limpiar    borra archivos auxiliares de LaTeX

DIAGRAMAS := $(patsubst %.puml,%.pdf,$(wildcard diagramas/*.puml))
LATEX := pdflatex -interaction=nonstopmode -halt-on-error

ERS := ers/ERS_Caiza_Freire_Medina.pdf
INFORME := informe/Informe_Caiza_Freire_Medina.pdf

.PHONY: all ers informe diagramas limpiar

all: $(ERS) $(INFORME)
ers: $(ERS)
informe: $(INFORME)
diagramas: $(DIAGRAMAS)

diagramas/%.pdf: diagramas/%.puml diagramas/estilo.iuml
	plantuml -tsvg $<
	rsvg-convert -f pdf -o $@ $(<:.puml=.svg)

# Tres pasadas: índice, referencias cruzadas y «Página X de Y».
$(ERS): ers/*.tex $(DIAGRAMAS)
	cd ers && for i in 1 2 3; do $(LATEX) $(notdir $(basename $@)).tex > /dev/null || { tail -30 $(notdir $(basename $@)).log; exit 1; }; done

$(INFORME): informe/*.tex $(DIAGRAMAS)
	cd informe && for i in 1 2 3; do $(LATEX) $(notdir $(basename $@)).tex > /dev/null || { tail -30 $(notdir $(basename $@)).log; exit 1; }; done

limpiar:
	rm -f */*.aux */*.log */*.out */*.toc */*.lof */*.lot diagramas/*.svg
