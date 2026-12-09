import {readFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import {runInNewContext} from 'node:vm';

const calendarSource=readFileSync(new URL('../../js/components/month-calendar.js',import.meta.url),'utf8');
const dialogSource=readFileSync(new URL('../../js/components/booking-dialog.js',import.meta.url),'utf8');
const wallTimeSource=readFileSync(new URL('../../js/modules/booking-wall-time.js',import.meta.url),'utf8');
const timelineSource=readFileSync(new URL('../../js/modules/booking-timeline.js',import.meta.url),'utf8');
const workflowSource=readFileSync(new URL('../../js/modules/booking-workflow.js',import.meta.url),'utf8');
const indexTemplate=readFileSync(new URL('../../templates/index.php',import.meta.url),'utf8');
const styleSource=readFileSync(new URL('../../css/style.css',import.meta.url),'utf8');
const roomWorkflowSource=readFileSync(new URL('../../js/modules/room-workflow.js',import.meta.url),'utf8');
const adminTemplate=readFileSync(new URL('../../templates/admin.php',import.meta.url),'utf8');
const retentionPolicySource=readFileSync(new URL('../../js/retention-policy.js',import.meta.url),'utf8');
const permissionSettingsSource=readFileSync(new URL('../../js/permission-settings.js',import.meta.url),'utf8');
const settingsTabsSource=readFileSync(new URL('../../js/shared/tabs.js',import.meta.url),'utf8')+'\n'+readFileSync(new URL('../../js/settings-tabs.js',import.meta.url),'utf8');
const roomManagementSettingsSource=readFileSync(new URL('../../js/room-management-settings.js',import.meta.url),'utf8');
const sources=['models/room.js','models/booking.js','repositories/room-repository.js','components/booking-dialog.js','components/room-settings.js','main.js','admin.js'].map((file)=>readFileSync(new URL(`../../js/${file}`,import.meta.url),'utf8')).join('\n')+calendarSource+wallTimeSource+timelineSource+workflowSource+roomWorkflowSource;
for(const contract of ['class Room extends BaseModel','class Booking extends BaseModel','class RoomRepository extends BaseRepository','this.post(\'/api/bookings\'','class MonthCalendar','class BookingDialog','class BookingWorkflow','class RoomSettings','class RoomWorkflow','flzrooms:add-booking','flz-room-admin-room-body','window.confirm','this.title = String','title: String(values.get','requiresInterventionReason','reason: String(values.get']) if(!sources.includes(contract)) throw new Error(`Frontendvertrag fehlt: ${contract}`);
for(const contract of ['name="reason"','minlength="10"','maxlength="500"','Keine Namen, Gesundheits-, Fall- oder anderen unnötigen Drittpersonenangaben']) if(!indexTemplate.includes(contract)) throw new Error(`Datenminimierter Begründungsvertrag fehlt: ${contract}`);
for(const contract of ['const sequence = ++loadSequence','if (sequence !== loadSequence) return;','if (sequence === loadSequence) notice.error','let month = formatMonth(new Date())']) if(!sources.includes(contract)) throw new Error(`Monatsladevertrag fehlt: ${contract}`);
for(const contract of ['class BookingTimeline','flz-room-day-schedule','gridTemplateRows = this.timeline.rows(points)','gridRow = `${this.timeline.line','points(bookings)','rows(points)']) if(!sources.includes(contract)) throw new Error(`Gemeinsamer Zeitachsenvertrag fehlt: ${contract}`);
for(const contract of ['this.opener = document.activeElement','this.errorNode','showError(error, fallback)','this.opener?.focus()']) if(!sources.includes(contract)) throw new Error(`Dialogvertrag fehlt: ${contract}`);
const context={window:{},Date,String,Set,Math,Number,TypeError,Intl}; runInNewContext(wallTimeSource,context,{filename:fileURLToPath(new URL('../../js/modules/booking-wall-time.js',import.meta.url))}); runInNewContext(timelineSource,context,{filename:fileURLToPath(new URL('../../js/modules/booking-timeline.js',import.meta.url))}); runInNewContext(calendarSource,context,{filename:fileURLToPath(new URL('../../js/components/month-calendar.js',import.meta.url))}); runInNewContext(dialogSource,context,{filename:fileURLToPath(new URL('../../js/components/booking-dialog.js',import.meta.url))}); const calculator=new context.window.FlzRooms.BookingTimeline();
const timeline=calculator.points([
    {startsAt:'2026-07-13T08:00:00',endsAt:'2026-07-13T09:00:00'},
    {startsAt:'2026-07-13T10:00:00',endsAt:'2026-07-13T11:00:00'},
]);
if(timeline.join(',')!=='0,480,540,600,660,1440') throw new Error(`Gemeinsame Zeitachse ist falsch: ${timeline.join(',')}`);
const rows=calculator.rows(timeline);
if(calculator.line(timeline,600)!==4||(rows.match(/minmax\(/g)||[]).length!==timeline.length-1||!rows.includes(', auto)')) throw new Error('Buchungspositionen werden nicht auf flexible gemeinsame Zeitzeilen abgebildet.');
const offsetTimestamp='2026-08-02T03:05:00+09:00';
const calendar=Object.create(context.window.FlzRooms.MonthCalendar.prototype);
const dialog=Object.create(context.window.FlzRooms.BookingDialog.prototype);
if(calculator.minute(offsetTimestamp)!==185) throw new Error('Die Zeitachse verschiebt fachliche Wandzeiten in die Browserzeitzone.');
if(calendar.dateKey(offsetTimestamp)!=='2026-08-02'||calendar.time(offsetTimestamp)!=='03:05') throw new Error('Der Kalender verschiebt fachliche Buchungszeiten in die Browserzeitzone.');
const localParts=dialog.localParts(offsetTimestamp);
if(localParts.date!=='2026-08-02'||localParts.time!=='03:05') throw new Error('Der Bearbeitungsdialog verschiebt fachliche Buchungszeiten in die Browserzeitzone.');
// ROOM-L10N: Wochentags-/Datumsnamen folgen der Nextcloud-Locale (Fallback de), nicht hartkodiertem Deutsch.
const l10nDate=new Date(2026,7,2); // 02.08.2026
const deLabel=calendar.dayLabelText(l10nDate);
const expectedDe=`${new Intl.DateTimeFormat('de',{weekday:'short'}).format(l10nDate)}, ${new Intl.DateTimeFormat('de',{day:'2-digit',month:'2-digit'}).format(l10nDate)}`;
if(deLabel!==expectedDe) throw new Error(`Fallback-Locale de fehlt: ${deLabel} != ${expectedDe}`);
const enContext={window:{OC:{getLocale:()=>'en'}},Date,String,Set,Math,Number,TypeError,Intl};
runInNewContext(calendarSource,enContext,{filename:fileURLToPath(new URL('../../js/components/month-calendar.js',import.meta.url))});
const calEn=Object.create(enContext.window.FlzRooms.MonthCalendar.prototype);
const enLabel=calEn.dayLabelText(l10nDate);
const expectedEn=`${new Intl.DateTimeFormat('en',{weekday:'short'}).format(l10nDate)}, ${new Intl.DateTimeFormat('en',{day:'2-digit',month:'2-digit'}).format(l10nDate)}`;
if(enLabel!==expectedEn||enLabel===deLabel) throw new Error(`Locale en wird nicht verwendet: ${enLabel} != ${expectedEn}`);
const workflowContext={window:{confirm:()=>true,prompt:()=> 'Abgestimmter organisatorischer Raumkonflikt.'}}; runInNewContext(workflowSource,workflowContext,{filename:fileURLToPath(new URL('../../js/modules/booking-workflow.js',import.meta.url))}); const calls=[];
const workflow=new workflowContext.window.FlzRooms.BookingWorkflow({
    repository:{createBooking:async(payload)=>calls.push(['create',payload]),updateBooking:async(id,payload)=>calls.push(['update',id,payload]),deleteBooking:async(id,payload)=>calls.push(['delete',id,payload])},
    notice:{success:(message)=>calls.push(['success',message]),error:(error,message)=>calls.push(['error',message])},dialog:{close:()=>calls.push(['close']),showError:(error,message)=>calls.push(['dialog-error',message])},reload:async()=>calls.push(['reload']),
});
await workflow.save({id:0,payload:{title:'Team'}}); await workflow.save({id:7,payload:{title:'Sitzung',reason:'Abgestimmter organisatorischer Raumkonflikt.'}}); await workflow.remove({id:7,requiresInterventionReason:true});
if(calls.filter(call=>call[0]==='create').length!==1||calls.filter(call=>call[0]==='update').length!==1||calls.filter(call=>call[0]==='delete').length!==1) throw new Error('Buchungsworkflow unterscheidet Anlegen, Bearbeiten und Löschen nicht korrekt.');
if(calls.find(call=>call[0]==='delete')?.[2]?.reason!=='Abgestimmter organisatorischer Raumkonflikt.') throw new Error('Löschender Sekretariatseingriff übermittelt keine Pflichtbegründung.');
workflow.repository.createBooking=async()=>{throw new Error('belegt');};
await workflow.save({id:0,payload:{title:'Konflikt'}});
if(calls.filter(call=>call[0]==='dialog-error').length!==1||calls.some(call=>call[0]==='error')) throw new Error('Fehler beim Speichern wird nicht im aktiven Buchungsdialog angezeigt.');
const roomWorkflowContext={window:{confirm:()=>true}}; runInNewContext(roomWorkflowSource,roomWorkflowContext,{filename:fileURLToPath(new URL('../../js/modules/room-workflow.js',import.meta.url))}); const roomCalls=[];
const roomWorkflow=new roomWorkflowContext.window.FlzRooms.RoomWorkflow({
    repository:{createRoom:async(payload)=>roomCalls.push(['create',payload]),updateRoom:async(id,payload)=>roomCalls.push(['update',id,payload]),deleteRoom:async(id)=>roomCalls.push(['delete',id])},
    notice:{success:(message)=>roomCalls.push(['success',message]),error:(error,message)=>roomCalls.push(['error',message])},reload:async()=>roomCalls.push(['reload']),
});
await roomWorkflow.create({name:'Nord'}); await roomWorkflow.update(3,{name:'Süd'}); await roomWorkflow.remove({id:3,name:'Süd'});
if(roomCalls.filter(call=>call[0]==='create').length!==1||roomCalls.filter(call=>call[0]==='update').length!==1||roomCalls.filter(call=>call[0]==='delete').length!==1) throw new Error('Raumworkflow unterscheidet Anlegen, Bearbeiten und Löschen nicht korrekt.');
for(const contract of ['class Tabs','shared.ui.Tabs','hash: true','role="tablist"','flz-room-tab-settings','flz-room-settings-view','aria-controls','aria-selected','ArrowLeft','ArrowRight','Home','End']) if(!settingsTabsSource.includes(contract)&&!indexTemplate.includes(contract)) throw new Error(`Zugänglicher Einstellungstab fehlt: ${contract}`);
if(!indexTemplate.includes("addScript('flzrooms','shared/tabs')")||indexTemplate.indexOf('shared/tabs')>indexTemplate.indexOf("'settings-tabs'")) throw new Error('shared/tabs wird nicht an der Position des bisherigen settings-tabs vor dem Auto-Init geladen.');
for(const contract of ['class PermissionSettings','data-permission-matrix-body','dataset.permissionKey','selectedOptions','organizationGroupIds']) {
    const expectedPresent=!['selectedOptions','organizationGroupIds'].includes(contract);
    if(expectedPresent&&!permissionSettingsSource.includes(contract)&&!indexTemplate.includes(contract)) throw new Error(`Rechtematrix fehlt: ${contract}`);
    if(!expectedPresent&&(permissionSettingsSource.includes(contract)||indexTemplate.includes(contract))) throw new Error(`Veraltete freie Gruppenzuordnung ist noch aktiv: ${contract}`);
}
for(const contract of ['repository.rooms()','flz-room-settings-room-body','flz-room-settings-room-form','new window.FlzRooms.RoomSettings','new window.FlzRooms.RoomWorkflow']) if(!roomManagementSettingsSource.includes(contract)&&!indexTemplate.includes(contract)) throw new Error(`Raumverwaltung im Einstellungstab fehlt: ${contract}`);
if(!readFileSync(new URL('../../js/repositories/room-repository.js',import.meta.url),'utf8').includes("this.request('/api/rooms')")) throw new Error('Die administrative Raumliste ist nicht von Buchungsdaten getrennt.');
const adminBookingModel=adminTemplate.indexOf("\\OCP\\Util::addScript('flzrooms', 'models/booking');");
const adminRepository=adminTemplate.indexOf("\\OCP\\Util::addScript('flzrooms', 'repositories/room-repository');");
if(adminBookingModel<0||adminRepository<0||adminBookingModel>adminRepository) throw new Error('Der Raum-Adminbereich lädt das Buchungsmodell nicht vor dem gemeinsamen Monats-Repository.');
for(const contract of ['id="flz-room-admin-access-overlay"','role="dialog"','aria-modal="true"','id="flz-room-admin-grant-warning"','aria-haspopup="dialog"','aria-controls="flz-room-admin-access-overlay"','aria-expanded','Datenschutzbeauftragte']) if(!indexTemplate.includes(contract)) throw new Error(`Overlay für fehlenden Admin-Vollzugriff fehlt: ${contract}`);
if(indexTemplate.includes('<details class="flz-room-admin-grant-warning"')||indexTemplate.includes('href="#flz-room-full-access"')) throw new Error('Warn-Icon/Verweis ist noch als details-Element bzw. Anchor umgesetzt.');
const overlayBundleSource=readFileSync(new URL('../../js/shared/overlay.js',import.meta.url),'utf8');
for(const contract of ['class="flz-shared-warn-trigger"','class="flz-shared-overlay"','\\OCP\\Util::addScript(\'flzrooms\',\'shared/overlay\')']) if(!indexTemplate.includes(contract)) throw new Error(`Geteilte Overlay-Klassen/Registrierung fehlen in der Vorlage: ${contract}`);
if(!overlayBundleSource.includes('.flz-shared-warn-trigger')||!overlayBundleSource.includes('.flz-shared-overlay')) throw new Error('Warn-Icon und Overlay werden nicht mehr durch das geteilte Bundle gestaltet.');
for(const contract of ['adminHistoryDurationPeriod','durationPeriod','expectedRevision']) if(!retentionPolicySource.includes(contract)||!indexTemplate.includes(contract)) throw new Error(`Retention-Konfigurationsfeld fehlt in Oberfläche oder Request: ${contract}`);
console.log('Filzmann Rooms frontend smoke test passed');
