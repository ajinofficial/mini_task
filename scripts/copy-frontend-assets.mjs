import {mkdir,copyFile,cp} from 'node:fs/promises';
const assets=[
 ['node_modules/bootstrap/dist/css/bootstrap.min.css','public/vendor/bootstrap/bootstrap.min.css'],
 ['node_modules/bootstrap-icons/font/bootstrap-icons.min.css','public/vendor/bootstrap-icons/bootstrap-icons.min.css'],
 ['node_modules/aos/dist/aos.css','public/vendor/aos/aos.css'],
 ['node_modules/aos/dist/aos.js','public/vendor/aos/aos.js'],
];
for(const [source,target] of assets){await mkdir(target.slice(0,target.lastIndexOf('/')),{recursive:true});await copyFile(source,target);}
await cp('node_modules/bootstrap-icons/font/fonts','public/vendor/bootstrap-icons/fonts',{recursive:true});
console.log('Local Bootstrap, icons, and AOS assets prepared.');
