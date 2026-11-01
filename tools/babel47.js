const babel=require('@babel/core');let src='';process.stdin.on('data',d=>src+=d).on('end',()=>{
 const r=babel.transformSync(src,{babelrc:false,configFile:false,sourceType:'script',compact:false,
   presets:[[require.resolve('@babel/preset-env'),{targets:{chrome:'47'},modules:false,bugfixes:true,loose:true}]]});
 process.stdout.write(r.code)});
