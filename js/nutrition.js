class NutritionTracker{

constructor(){

this.currentDate=new Date().toISOString().split("T")[0];

this.dailyStats={
calories:{consumed:0,target:2000},
macros:{protein:0,carbs:0,fat:0},
meals:0,
water:{logged:0,target:2000}
};

this.userProfile=null;
this.ready=false;

this.init();

}

/* ================= INIT ================= */

async init(){

await new Promise(r=>setTimeout(r,150));

const token=DietTrackerAPI.getToken();

if(!token || token==="null" || token==="undefined"){
console.warn("No valid token, nutrition paused");
return;
}

this.ready=true;

/* cached profile */

try{
this.userProfile=JSON.parse(localStorage.getItem("dietTrackerUser")||"{}");
}catch{
this.userProfile={};
}

try{

await this.loadProfile();
await this.loadDailyStats();

}catch(e){
console.warn("Nutrition load warning:",e.message);
}

this.setupEventListeners();
this.updateNutritionDisplay();

}

/* ================= PROFILE ================= */

async loadProfile(){

if(!this.ready) return;

try{

const r=await DietTrackerAPI.getProfile();

this.userProfile=
r?.data?.profile ??
r?.profile ??
r?.data ??
this.userProfile ??
{};

localStorage.setItem(
"dietTrackerUser",
JSON.stringify(this.userProfile)
);

}catch(e){
console.warn("Profile fetch skipped:",e.message);
}

}

/* ================= DAILY ================= */

async loadDailyStats(date=this.currentDate){

if(!this.ready) return;

try{

const r=await DietTrackerAPI.getDailySummary(date);

const s=(typeof r==="object")
? (r.data?.nutrition || r.nutrition || {})
: {};

/* normalize water target */

let waterTarget=
this.userProfile?.water_intake_goal ??
s.water?.target ??
2000;

/* convert liters → ml if needed */

if(waterTarget < 20) waterTarget*=1000;

this.dailyStats.calories={
consumed:s.calories?.consumed ?? 0,
target:this.userProfile?.daily_calorie_target ?? s.calories?.target ?? 2000
};

this.dailyStats.macros=s.macros ?? {protein:0,carbs:0,fat:0};

this.dailyStats.meals=s.meals?.count ?? 0;

this.dailyStats.water={
logged:s.water?.logged ?? 0,
target:waterTarget
};

}catch(e){

console.warn("Daily stats skipped:",e.message);

}

}

/* ================= WATER ================= */

async logWater(amount){

if(!this.ready) return;

try{

await DietTrackerAPI.request(
"nutrition.php?action=log_water",
{
method:"POST",
body:{amount,date:this.currentDate},
cache:"no-store"
}
);

await this.loadDailyStats();
this.updateNutritionDisplay();

alert("Water logged");

}catch(e){
alert(e.message);
}

}

/* ================= EVENTS ================= */

setupEventListeners(){

document.addEventListener("click",e=>{

const btn=e.target.closest("[data-water]");
if(!btn) return;

const amount=parseFloat(btn.dataset.water||0.25);

this.logWater(amount);

});

}

/* ================= UI ================= */

updateNutritionDisplay(){

const c=this.dailyStats.calories.consumed||0;
const t=this.dailyStats.calories.target||2000;

const c1=document.getElementById("currentCalories");
if(c1) c1.textContent=Math.round(c);

const c2=document.getElementById("remainingCalories");
if(c2) c2.textContent=Math.max(0,t-c);

/* macros */

["protein","carbs","fat"].forEach(m=>{

const el=document.getElementById(m+"Today");
if(el) el.textContent=Math.round(this.dailyStats.macros[m]||0);

});

/* water */

const wt=document.getElementById("waterToday");

if(wt){

const logged=(this.dailyStats.water.logged||0)/1000;
const target=(this.dailyStats.water.target||2000)/1000;

wt.textContent=`${logged.toFixed(2)}L / ${target.toFixed(2)}L`;

}

}

}

document.addEventListener("DOMContentLoaded",()=>{
window.nutrition=new NutritionTracker();
});
