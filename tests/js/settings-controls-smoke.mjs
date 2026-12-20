import {readFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import {runInNewContext} from 'node:vm';

const permissionsPath=fileURLToPath(new URL('../../js/permission-settings.js',import.meta.url));
const permissionsSource=readFileSync(permissionsPath,'utf8');

const submit={disabled:false};
const matrixBody={children:[],replaceChildren(){this.children=[];},append(node){this.children.push(node);}};
const matrixHead={children:[],replaceChildren(){this.children=[];},append(node){this.children.push(node);}};
const form={listeners:{},addEventListener(name,listener){this.listeners[name]=listener;},querySelector:selector=>selector==='[type="submit"]'?submit:selector==='[data-permission-matrix-head]'?matrixHead:matrixBody};
const status={attributes:new Map(),textContent:'',setAttribute(name,value){this.attributes.set(name,value);}};
const created=[];
const permissionDocument={
    getElementById:()=>null,
    createElement(tag){const node={tag,value:'',textContent:'',checked:false,disabled:false,dataset:{},children:[],attributes:new Map(),append(...items){this.children.push(...items);},setAttribute(name,value){this.attributes.set(name,value);}};created.push(node);return node;},
};
const calls=[];
const client={request:async(path,options)=>{calls.push([path,options]);return {assignments:{'room.read':['pfk'],'room.manage':[]}};}};
const permissionsContext={window:{OCA:{FlzRooms:{Shared:{api:{ApiClient:class{}}}}}},document:permissionDocument,Array,JSON,Set};
runInNewContext(permissionsSource,permissionsContext,{filename:permissionsPath});
const settings=new permissionsContext.window.FlzRooms.PermissionSettings({form,status,client,document:permissionDocument});
if(!submit.disabled)throw new Error('Die Rechtezuordnung ist vor dem vollständigen Laden des Organigrammkatalogs schreibbar.');
settings.render({
    status:'VALID',message:null,
    roles:[{roleKey:'pfk',label:'Pflegefachkraft'},{roleKey:'secretariat',label:'Sekretariat'}],
    permissions:[{permissionKey:'room.read',label:'Raumplan lesen',description:'Lesen'},{permissionKey:'room.manage',label:'Räume verwalten',description:'Verwalten'}],
    assignments:{'room.read':['pfk','secretariat'],'room.manage':['secretariat']},
});
const checkboxes=created.filter(node=>node.tag==='input');
const headings=created.filter(node=>node.tag==='th');
if(headings.length!==5||headings[0].textContent!=='Berechtigung'||headings[1].textContent!=='Pflegefachkraft'||headings[2].textContent!=='Sekretariat'||headings[3].textContent!=='Raumplan lesen'||headings[4].textContent!=='Räume verwalten')throw new Error('Die Matrix zeigt Berechtigungen als Zeilen und Rollen als Spalten.');
if(checkboxes.length!==4||!checkboxes[0].checked||!checkboxes[1].checked||checkboxes[2].checked||!checkboxes[3].checked||checkboxes[0].attributes.get('aria-label')!=='Raumplan lesen: Pflegefachkraft'||checkboxes[0].dataset.permissionKey!=='room.read')throw new Error('Semantische Berechtigungen und Einzelrollen werden nicht als zugängliche Matrix dargestellt.');
checkboxes.forEach(box=>{box.checked=box.dataset.permissionKey==='room.manage'&&box.value==='pfk';});
await settings.save();
const body=JSON.parse(calls.at(-1)[1].body);
if(body.assignments['room.manage'].join(',')!=='pfk'||body.assignments['room.read'].length!==0)throw new Error('Die Matrix wird nicht als geschlossene semantische Rechtezuordnung gespeichert.');
settings.render({status:'INVALID',message:'Ungültig',roles:[],permissions:[],assignments:{}});
if(!submit.disabled||status.attributes.get('role')!=='alert')throw new Error('Ein ungültiger Snapshot sperrt die Rechtezuordnung nicht fail-closed.');

console.log('Filzmann Rooms settings controls smoke passed');
