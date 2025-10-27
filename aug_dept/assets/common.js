
// common.js - centralized storage helpers and change log
(function(window){
  window.AppStore = {
    getThresholds: function(){
      return {
        low: parseInt(localStorage.getItem('lowThreshold') || '5',10),
        critical: parseInt(localStorage.getItem('criticalThreshold') || '2',10),
        theme: localStorage.getItem('theme') || 'light'
      };
    },
    saveThresholds: function(low,critical){
      localStorage.setItem('lowThreshold', low);
      localStorage.setItem('criticalThreshold', critical);
      this.addChangeLog('thresholds_updated', {low:low, critical:critical});
    },
    addChangeLog: function(action, payload){
      try {
        const logs = JSON.parse(localStorage.getItem('changeLog')||'[]');
        logs.unshift({ts: new Date().toISOString(), action: action, payload: payload});
        // keep last 100
        localStorage.setItem('changeLog', JSON.stringify(logs.slice(0,100)));
      } catch(e){}
    },
    getChangeLog: function(limit=10){
      try {
        const logs = JSON.parse(localStorage.getItem('changeLog')||'[]');
        return logs.slice(0,limit);
      } catch(e){ return []; }
    },
    // simple users store for User Management page
    getUsers: function(){
      try {
        return JSON.parse(localStorage.getItem('users')||'[]');
      } catch(e){ return []; }
    },
    saveUsers: function(users){
      localStorage.setItem('users', JSON.stringify(users));
    },
    addUser: function(u){
      const users = this.getUsers();
      users.push(u);
      this.saveUsers(users);
      this.addChangeLog('user_added', {username: u.username});
    },
    updateUser: function(idx, u){
      const users = this.getUsers();
      users[idx] = u;
      this.saveUsers(users);
      this.addChangeLog('user_updated', {username: u.username});
    },
    removeUser: function(idx){
      const users = this.getUsers();
      const removed = users.splice(idx,1);
      this.saveUsers(users);
      if(removed[0]) this.addChangeLog('user_removed', {username: removed[0].username});
    }
  };
})(window);
