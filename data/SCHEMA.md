# Formato de cada lição (arquivo /home/claude/data/lNN.json, NN com dois dígitos)

Escreva JSON válido (UTF-8, sem comentários). Todo texto em português do Brasil.

{
  "n": 1,                                  // número da lição
  "date": "3 de outubro",                  // data do sábado, como está no PDF
  "title": "Oposição em Icônio",           // título da lição
  "subtitle": "frase-resumo que aparece abaixo do título no PDF",
  "refs": "Atos 14:1-7",                   // referências da lição (como no PDF)
  "study": "Os Embaixadores, p. 179-185",  // leitura indicada (ex.: livro de E. G. White), ou "" se não houver
  "verse": {"text": "texto EXATO do verso para decorar como está no PDF", "ref": "1 Tessalonicenses 2:2, NAA"},
  "msg": "mensagem central exata do PDF",
  "summary": "3 a 4 frases, com SUAS palavras, resumindo a história da lição (não copie frases da revista)",
  "days": [ {"d": "Sábado", "t": "..."}, {"d": "Domingo", "t": "..."}, ... até "Sexta" ],
           // atividade de cada dia, parafraseada e curta (até ~30 palavras cada). Inclua o texto bíblico a ler.
           // Opcional: "rv": "Salmo 120", o salmo do dia do Reavivados por Sua Palavra (Pré-adolescentes).
           // A interface mostra numa linha própria, então não repita o salmo no fim de "t".
  "weekly": {"title": "nome da atividade da semana", "how": "como funciona, em 1-2 frases", "answer": "resposta, se for possível deduzir com segurança; senão \"\""},
           // Opcional: "puzzle": o enigma em texto (ex.: a frase com asteriscos no lugar das vogais), quando ele
           // pode ser escrito sem a figura da revista. Sem "puzzle", o slide avisa que o enigma está na revista.
  "questions": [ {"d": "Segunda", "q": "pergunta", "o": ["opção", "opção", "opção"], "a": 0, "r": "Atos 14:3"} ],   // EXATAMENTE 10
           // "d": o dia da semana de estudo a que a pergunta se refere (o texto bíblico ou a parte da história daquele dia).
           // Na ordem dos dias, pelo menos 1 de Domingo a Sexta (o Sábado é opcional). Na apresentação, cada dia
           // aparece num slide, seguido das suas perguntas. A aula de sábado recapitula a semana anterior.
           // 3 opções cada; "a" é o índice da correta — VARIE a posição da correta (0,1,2) entre as perguntas.
           // Distratores plausíveis mas claramente errados para quem leu. Tudo verificável na lição ou na Bíblia.
  "tf": [ {"t": "afirmação", "a": true, "x": "explicação curta quando for falsa (ou \"\")", "r": "ref"} ],   // EXATAMENTE 8, mistura de V e F
  "questions_game": [ {"q": "...", "o": ["...", "...", "..."], "a": 2, "r": "ref"} ],   // 10 perguntas EXTRAS, só para o jogo (mesmo formato de questions)
           // não repita nenhuma pergunta de questions nem de tf; o jogo sorteia estas antes das da apresentação
  "tf_game": [ {"t": "...", "a": false, "x": "...", "r": "ref"} ],   // 6 afirmações EXTRAS, só para o jogo (mesmo formato de tf)
  "who": {"names": ["Paulo", "Barnabé", ...], "items": [ {"t": "frase curta dita por alguém na história/Bíblia", "a": "nome exatamente igual a um de names", "r": "ref"} ]},
           // names: 5 a 7 personagens/grupos. items: 5 a 8. Se a lição tiver poucas falas, use as que houver (mínimo 4).
  "words": [ ["PALAVRA", "dica curta"] ],   // EXATAMENTE 10; palavra única em MAIÚSCULAS (acentos permitidos), 4 a 11 letras, sem espaço nem hífen
  "order": [ {"t": "título curto", "r": "ref", "e": ["fato 1", "fato 2", "fato 3", "fato 4"]} ],  // EXATAMENTE 2 conjuntos, fatos em ordem cronológica correta, cada fato até ~8 palavras
  "report": [ {"t": "missão de repórter: o juvenil conta um trecho da história em 30s", "r": "ref"} ],   // EXATAMENTE 4
  "testimony": "uma pergunta pessoal ligada à mensagem central, para o juvenil responder em 30s",
  "theme": {
     "help": "nome curto (1-2 palavras) de uma AJUDA tirada da história, ex.: 'Soldados', 'Anjo', 'Estrela'",
     "helpText": "frase curta: o que aconteceu de bom na história, que faz o jogador subir 1 degrau sem responder (não escreva a regra no texto)",
     "trouble": "nome curto (1-2 palavras) de um PERIGO da história, ex.: 'Tumulto!', 'Apedrejamento!'",
     "troubleText": "frase curta: o perigo da história, quando o jogador perde a vez (não escreva a regra no texto)"
  },
  "color": "#hex"   // uma cor viva que combine com o tema da lição (fundo escuro), diferente para cada lição
}

Regras:
- Leia o PDF inteiro com mcp__Google_Drive__read_file_content (carregue a ferramenta antes com ToolSearch: "select:mcp__Google_Drive__read_file_content").
- Use a história da lição e o texto bíblico indicado. Pode consultar sua memória da Bíblia para os detalhes do texto indicado, mas não invente fatos.
- Não copie parágrafos da revista; só o verso para decorar, a mensagem central e o título são copiados exatamente.
- Público: adolescentes de 12-14 anos. Linguagem simples e animada.
- Valide o JSON antes de terminar: python3 -c "import json;json.load(open('/home/claude/data/lNN.json'))"
- Resposta final: só uma linha dizendo quais arquivos foram escritos e qualquer dúvida/inconsistência que encontrou no PDF.
