class DietTrackerApp {

constructor(){

this.currentUser=null;
this.currentDate=new Date().toISOString().split("T")[0];
this.allMeals=[];
this.ready=false;

/* ⭐ WAIT FOR AUTH MODULE */
setTimeout(()=>this.init(),100);

}

async init(){

const ok=await this.checkAuth();

if(!ok) return;

this.ready=true;

this.setupEventListeners();
this.updateCurrentDate();

const page=location.pathname.toLowerCase();

try{

if(page.includes("dashboard")) await this.loadDashboard();
else if(page.includes("logs")) await this.loadMealsForDate();
else if(page.includes("profile")) await this.loadProfile();

}catch(e){
console.warn("Page load issue:",e.message);
}

}

/* ================= AUTH ================= */

async checkAuth(){

const token=localStorage.getItem("dietTrackerToken");

if(!token || token==="null" || token==="undefined"){
return false;
}

/* cached user */

try{
this.currentUser=JSON.parse(localStorage.getItem("dietTrackerUser")||"{}");
}catch{
this.currentUser={};
}

this.updateUserInfo();

/* refresh profile silently */

try{

const r=await DietTrackerAPI.getProfile();

this.currentUser=
r?.data?.profile ??
r?.profile ??
r?.data ??
this.currentUser;

localStorage.setItem(
"dietTrackerUser",
JSON.stringify(this.currentUser)
);

this.updateUserInfo();

}catch(e){

console.warn("Profile refresh skipped:",e.message);

}

return true;

}

/* ================= DASHBOARD ================= */

async loadDashboard(){

const [profile,summary,meals]=await Promise.allSettled([

DietTrackerAPI.getProfile(),
DietTrackerAPI.getDailySummary(this.currentDate),
DietTrackerAPI.getMeals(this.currentDate)

]);

if(profile.status==="fulfilled"){

this.currentUser=
profile.value?.data?.profile ??
profile.value?.profile ??
profile.value?.data ??
this.currentUser;

localStorage.setItem(
"dietTrackerUser",
JSON.stringify(this.currentUser)
);

}

this.updateUserInfo();
this.updateProfileUI(this.currentUser);

if(summary.status==="fulfilled"){
this.updateStatsUI(summary.value?.data ?? summary.value);
}

if(meals.status==="fulfilled"){

this.allMeals=
meals.value?.data?.meals ??
meals.value?.data?.logs ??
meals.value?.meals ??
meals.value?.logs ??
[];

this.renderMeals();

}

}

/* ================= MEALS ================= */

async loadMealsForDate(date=this.currentDate){

if(!this.ready) return;

try{

const r=await DietTrackerAPI.getMeals(date);

this.allMeals=
r?.data?.meals ??
r?.data?.logs ??
r?.meals ??
r?.logs ??
[];

this.renderMeals();

}catch(e){
console.warn("Meals load failed:",e.message);
}

}

/* ================= RENDER ================= */

renderMeals(){

const box=document.querySelector("#mealsList, .meals-container");
if(!box) return;

if(!this.allMeals.length){

box.innerHTML="<p class='text-center'>No meals</p>";
return;

}

box.innerHTML=this.allMeals.map(m=>`

<div class="meal-item">
<b>${m.food_name||m.name||"Meal"}</b><br>
${m.meal_type||""} — ${Math.round(m.calories_consumed||m.calories||0)} kcal
<button data-meal-id="${m.id}" class="btn-delete">🗑</button>
</div>

`).join("");

}

/* ================= DELETE ================= */

async deleteMeal(id){

try{

await DietTrackerAPI.deleteMeal(id);
await this.loadMealsForDate();
alert("Meal deleted");

}catch(e){
alert(e.message||"Delete failed");
}

}

/* ================= PROFILE ================= */

async loadProfile(){

if(!this.ready) return;

try{

const r=await DietTrackerAPI.getProfile();

this.currentUser=
r?.data?.profile ??
r?.profile ??
r?.data ??
this.currentUser;

localStorage.setItem(
"dietTrackerUser",
JSON.stringify(this.currentUser)
);

this.updateUserInfo();
this.updateProfileUI(this.currentUser);

}catch(e){
console.warn("Profile load skipped:",e.message);
}

}

/* ================= UI ================= */

updateUserInfo(){

const u=this.currentUser||{};
const name=u.username||(u.email||"").split("@")[0]||"User";

document.querySelectorAll(
".username,#userName,#userNameNav"
).forEach(e=>e.textContent=name);

}

updateProfileUI(p){

if(!p) return;

["height","weight","age","daily_calorie_target"].forEach(k=>{

const el=document.getElementById(k);
if(el && p[k]!==undefined) el.value=p[k];

});

}

updateStatsUI(summary){

const s=(typeof summary==="object")
? (summary.nutrition||summary)
: {};

const calories=s.calories?.consumed ?? 0;
const target=this.currentUser?.daily_calorie_target ?? s.calories?.target ?? 2000;

const el1=document.getElementById("totalCalories");
if(el1) el1.textContent=Math.round(calories);

const el2=document.getElementById("caloriesRemaining");
if(el2) el2.textContent=Math.max(0,target-calories);

}

/* ================= EVENTS ================= */

setupEventListeners(){

document.addEventListener("click",e=>{

const id=e.target.dataset?.mealId;
if(id) this.deleteMeal(id);

});

}

updateCurrentDate(){
document.querySelectorAll("#dateInput")
.forEach(i=>i.value=this.currentDate);
}

}

document.addEventListener("DOMContentLoaded",()=>{
window.app=new DietTrackerApp();
});
