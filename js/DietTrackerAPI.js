class DietTrackerAPI {

static apiBaseUrl="http://localhost/diet-tracker/backend";
static tokenKey="dietTrackerToken";

/* ================= TOKEN ================= */

static getToken(){

const t=localStorage.getItem(this.tokenKey);

if(!t) return null;

const clean=t.trim();

if(!clean || clean==="null" || clean==="undefined"){
return null;
}

return clean;

}

/* ================= HEADERS ================= */

static getHeaders(skip=false){

const h={"Content-Type":"application/json"};

if(!skip){

const t=this.getToken();

if(t){
h["Authorization"]="Bearer "+t;
}

}

return h;

}

/* ================= REQUEST ================= */

static async request(endpoint,opt={}){

const url=`${this.apiBaseUrl}/${endpoint}`;

const skip =
endpoint.includes("login") ||
endpoint.includes("register");

const cfg={
method:opt.method||"GET",
headers:this.getHeaders(skip),
cache:"no-store"
};

if(opt.body){
cfg.body=JSON.stringify(opt.body);
}

let res;

try{
res=await fetch(url,cfg);
}catch(e){
throw new Error("Server unreachable");
}

/* ===== ALWAYS READ TEXT FIRST ===== */

const text=await res.text();

let data={};

try{
data=JSON.parse(text);
}catch{

console.error("INVALID JSON FROM SERVER:",text);

throw new Error(
text.includes("<br") 
? "PHP Fatal Error (check backend console)" 
: "Server returned invalid JSON"
);

}

/* ================= ERROR ================= */

if(!res.ok){

if(res.status===401){

console.warn("TOKEN INVALID → removed");

localStorage.removeItem(this.tokenKey);

}

throw new Error(data.message||"Request failed");

}

return data;

}

/* ================= AUTH ================= */

static async login(d){

const r=await this.request(
"auth.php?action=login",
{method:"POST",body:d}
);

const token=r?.data?.token||r?.token;

if(token){

localStorage.setItem(this.tokenKey,token.trim());

console.log("TOKEN SAVED");

}

return r;

}

static async register(d){

const r=await this.request(
"auth.php?action=register",
{method:"POST",body:d}
);

const token=r?.data?.token||r?.token;

if(token){
localStorage.setItem(this.tokenKey,token.trim());
}

return r;

}

/* ================= PROFILE ================= */

static getProfile(){
return this.request("profile.php");
}

static updateProfile(d){
return this.request("profile.php",{method:"POST",body:d});
}

/* ================= MEALS ================= */

static getMeals(date=null){

return this.request(
`meals.php${date?`?date=${date}`:""}`
);

}

static createMeal(d){

return this.request(
"meals.php?action=log",
{method:"POST",body:d}
);

}

static deleteMeal(id){

return this.request(
`meals.php?id=${id}`,
{method:"DELETE"}
);

}

/* ================= SUMMARY ================= */

static getDailySummary(date=null){

return this.request(
`nutrition.php${date?`?date=${date}`:""}`
);

}

/* ================= STATE ================= */

static isAuthenticated(){
return !!this.getToken();
}

/* ================= LOGOUT ================= */

static logout(){

[
"dietTrackerToken",
"dietTrackerUser"
].forEach(k=>localStorage.removeItem(k));

location.replace("login.html");

}

}

window.DietTrackerAPI=DietTrackerAPI;