/* =========================================
AUTH SYSTEM — FINAL REAL SAFE VERSION
========================================= */

class AuthModule{

constructor(){

this.tokenKey="dietTrackerToken";
this.userKey="dietTrackerUser";

/* ✅ INIT IMMEDIATELY (NO TIMEOUT) */
this.init();

}

/* ================= INIT ================= */

init(){

console.log("🔐 Auth READY");

this.setupLoginForm();
this.setupRegisterForm();
this.setupLogout();

this.handleRouting();

}

/* ================= TOKEN ================= */

getToken(){
return localStorage.getItem(this.tokenKey);
}

isLogged(){
return !!this.getToken();
}

/* ================= ROUTING ================= */

handleRouting(){

const page=(location.pathname.split("/").pop()||"dashboard.html").toLowerCase();

const logged=this.isLogged();

/* PUBLIC */

if(page==="login.html"||page==="register.html"){

if(logged){
location.replace("dashboard.html");
}

return;
}

/* PRIVATE */

if(!logged){
location.replace("login.html");
}

}

/* ================= LOGIN ================= */

setupLoginForm(){

const form=document.getElementById("loginForm");
if(!form) return;

form.addEventListener("submit",async e=>{

e.preventDefault();

const email=document.getElementById("email")?.value.trim();
const password=document.getElementById("password")?.value;

try{

const r=await DietTrackerAPI.login({email,password});

/* ⭐ DO NOT SAVE TOKEN AGAIN */
/* API already saved it */

const profile=r?.data?.profile||{};
localStorage.setItem(this.userKey,JSON.stringify(profile));

location.replace("dashboard.html");

}catch(err){

alert(err.message||"Login failed");

}

});

}

/* ================= REGISTER ================= */

setupRegisterForm(){

const form=document.getElementById("registerForm");
if(!form) return;

form.addEventListener("submit",async e=>{

e.preventDefault();

const username=
document.getElementById("username")?.value ||
(document.getElementById("firstName")?.value+" "+
document.getElementById("lastName")?.value).trim();

const email=document.getElementById("email")?.value.trim().toLowerCase();
const password=document.getElementById("password")?.value;

try{

const r=await DietTrackerAPI.register({username,email,password});

/* ⭐ DO NOT SAVE TOKEN AGAIN */

const profile=r?.data?.profile||{};
localStorage.setItem(this.userKey,JSON.stringify(profile));

location.replace("dashboard.html");

}catch(err){

alert(err.message||"Register failed");

}

});

}

/* ================= LOGOUT ================= */

setupLogout(){

document.addEventListener("click",e=>{

if(e.target.matches("#logoutBtn,.logout-btn")){

localStorage.removeItem(this.tokenKey);
localStorage.removeItem(this.userKey);

location.replace("login.html");

}

});

}

}

/* START */

window.addEventListener("DOMContentLoaded",()=>{
window.auth=new AuthModule();
});
