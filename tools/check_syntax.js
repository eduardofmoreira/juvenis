// Verifica se o JS gerado só usa sintaxe que o Chromium 47 (TV Samsung 2017) entende.
// Uso: node tools/check_syntax.js dist/plataforma.html dist/index.html
const fs=require('fs'),acorn=require('acorn'),walk=require('acorn-walk');
let fail=0;
for(const f of process.argv.slice(2)){
  const s=fs.readFileSync(f,'utf8');const js=s.slice(s.indexOf('<script>')+8,s.lastIndexOf('</script>'));
  const ast=acorn.parse(js,{ecmaVersion:2022});const bad={};
  walk.full(ast,n=>{let k=null;
    if(n.type==='VariableDeclaration'&&n.kind!=='var')k='let/const';
    if(n.type==='ObjectPattern'||n.type==='ArrayPattern')k='destructuring';
    if(n.type==='AssignmentPattern')k='default param';
    if(n.type==='ObjectExpression'&&n.properties.some(p=>p.type==='SpreadElement'))k='object spread';
    if(n.type==='ChainExpression')k='?.';
    if(n.type==='LogicalExpression'&&n.operator==='??')k='??';
    if(n.type==='ClassDeclaration')k='class';
    if(n.async)k='async';
    if(k)bad[k]=(bad[k]||0)+1});
  const ok=!Object.keys(bad).length;if(!ok)fail=1;
  console.log(f, ok?'OK (Chromium 47)':'INCOMPATÍVEL: '+JSON.stringify(bad));
}
process.exit(fail);
