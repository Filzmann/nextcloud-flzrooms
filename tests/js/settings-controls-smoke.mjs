import {readFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import {runInNewContext} from 'node:vm';

const bundleTabsPath=fileURLToPath(new URL('../../js/shared/tabs.js',import.meta.url));
const tabsPath=fileURLToPath(new URL('../../js/settings-tabs.js',import.meta.url));
const permissionsPath=fileURLToPath(new URL('../../js/permission-settings.js',import.meta.url));
const bundleTabsSource=readFileSync(bundleTabsPath,'utf8');
const tabsSource=readFileSync(tabsPath,'utf8');
const permissionsSource=readFileSync(permissionsPath,'utf8');

const element=(attributes={})=>({attributes:new Map(Object.entries(attributes)),listeners:{},dataset:{},hidden:false,focused:false,disabled:false,
    setAttribute(name,value){this.attributes.set(name,String(value));},getAttribute(name){return this.attributes.get(name)??null;},
    addEventListener(name,listener){(this.listeners[name]=this.listeners[name]||[]).push(listener);},focus(){this.focused=true;},
});
const calendarTab=element({'aria-controls':'calendar','aria-selected':'true'});
const settingsTab=element({'aria-controls':'settings','aria-selected':'false'});
const calendarPanel=element();
const settingsPanel=element();
const settingsTarget=element();
calendarPanel.contains=()=>false;
settingsPanel.contains=node=>node===settingsTarget;
const tabDocument={
    querySelectorAll:selector=>selector==='[role="tablist"] [role="tab"]'?[calendarTab,settingsTab]:[],
    getElementById:id=>({calendar:calendarPanel,settings:settingsPanel,'flz-room-full-access':settingsTarget}[id]??null),
};
const tabsContext={window:{location:{hash:'#flz-room-full-access'}},document:tabDocument};
runInNewContext(bundleTabsSource,tabsContext,{filename:bundleTabsPath});
if(typeof tabsContext.window.OCA?.FlzRooms?.Shared?.ui?.Tabs!=='function')throw new Error('Das gebündelte flz_shared-Tabs stellt shared.ui.Tabs nicht bereit.');
runInNewContext(tabsSource,tabsContext,{filename:tabsPath});
if(settingsTab.getAttribute('aria-selected')!=='true'||settingsTab.getAttribute('tabindex')!=='0'||calendarTab.getAttribute('tabindex')!=='-1'||settingsPanel.hidden||!calendarPanel.hidden)throw new Error('Ein direkter Einstellungslink aktiviert den zugehörigen Tab nicht.');
let prevented=false;
settingsTab.listeners.keydown[0]({key:'ArrowLeft',preventDefault:()=>{prevented=true;}});
if(!prevented||calendarTab.getAttribute('aria-selected')!=='true'||calendarTab.getAttribute('tabindex')!=='0'||!calendarTab.focused||settingsPanel.hidden!==true)throw new Error('Einstellungstab ist nicht mit der Tastatur umschaltbar.');
settingsTab.listeners.click[0]();
if(settingsTab.getAttribute('aria-selected')!=='true'||!calendarPanel.hidden||settingsPanel.hidden)throw new Error('Ein Klick aktiviert nicht den angeklickten Tab.');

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
