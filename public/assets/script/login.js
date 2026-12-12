// Reemplazo del nodo de contraseña (Helium no recalcula su borde en el original)
const pwdOriginal = document.getElementById('loginPassword');
if (pwdOriginal) pwdOriginal.replaceWith(pwdOriginal.cloneNode(true));

const inputCedula = document.querySelectorAll("input[name=cedula]")

const inputFecha = document.querySelectorAll('input[name=fecha_nacimiento]');

if (inputFecha.length > 0) {
    const hoy = new Date();
    const hoyFormateada = hoy.toLocaleDateString('sv-SE');

    const añoMinimo = hoy.getFullYear() - 110;
    const fechaMinFormateada = `${añoMinimo}-${String(hoy.getMonth() + 1).padStart(2, '0')}-${String(hoy.getDate()).padStart(2, '0')}`;

    inputFecha.forEach(input => {
        input.max = hoyFormateada;
        input.min = fechaMinFormateada;
    });
}

async function cargarPnfsPorNucleo(idNucleo, selectPnfElement, pnfSeleccionado = null) {
    
    if (!selectPnfElement) return;

    selectPnfElement.innerHTML = '<option value="">No aplica / Seleccione...</option>';
    selectPnfElement.disabled = true;

    if (!idNucleo || idNucleo === "") {
        return;
    }

    try {
        const response = await fetch(`api/nucleos/pnfs/${idNucleo}`)
        const result = await response.json().catch(() => null)

        if (!response.ok) {
            const error = (result?.message ?? "") || response.status+": "+response.statusText
            throw new Error(error)
        }
            
        if (!result) {
            throw new Error("La respuesta no es JSON")
        }

        if (result.status === "ok") {
            const pnfs = result.data
            if (Array.isArray(pnfs) && pnfs.length > 0) {
                selectPnfElement.disabled = false;
                pnfs.forEach(pnf => {
                    const opt = document.createElement('option');
                    opt.value = pnf.id_pnf;
                    opt.textContent = pnf.nombre_pnf;
                    if (pnfSeleccionado && String(pnf.id_pnf) === String(pnfSeleccionado)) {
                        opt.selected = true;
                    }
                    selectPnfElement.appendChild(opt);
                });
            }
        }

    } catch (error) {
        console.error(error)
    }
}

const selectNucleoReg = document.getElementById('nucleo_id');
const selectPnfReg = document.getElementById('pnf_id');
if (selectNucleoReg && selectPnfReg) {
    selectNucleoReg.addEventListener('change', function() {
        cargarPnfsPorNucleo(this.value, selectPnfReg);
    });
}

const loginForm = document.getElementById("loginForm")

if (loginForm) {
    const $inputCedula = $('#inputCedula');
    const $inputPassword = $('#loginPassword');

    const marcarClaveInvalida = () => {
        if (!$inputPassword.length) return;
        $inputPassword.removeClass("is-valid is-invalid");
        void $inputPassword[0].offsetWidth;
        $inputPassword.addClass("is-invalid");
    };

    const $submitBtn = $('#loginForm button[type="submit"]');

    $inputCedula.on('blur', function() {
        const cedula = $(this).val().replace(/\D/g, "");
        let $cedulaAlert = $("#cedulaAlert");

        if (cedula.length === 0) {
            $inputCedula.css("border", "");
            $submitBtn.prop("disabled", true);
            $cedulaAlert.text("");
            $cedulaAlert.remove();
            return;
        }

        // Si tiene menos de 7 caracteres, no ha
        if (cedula.length < 7) {
            $submitBtn.prop("disabled", true);
            $cedulaAlert.text("");
            return;
        }

        // Consulta de cédula
        $.ajax({
            url: `api/auth/${cedula}`,
            type: "GET",
            dataType: "json",
            success: function(result) {
                if ($cedulaAlert.length === 0) {
                    $cedulaAlert = $("<div>", {
                        id: "cedulaAlert",
                        role: "status",
                        "aria-live": "polite",
                        "aria-atomic": "true",
                        css: { 
                            "font-size": "13px", 
                            "font-weight": "500", 
                            "opacity": "1"
                        }
                    });
                    $inputCedula.after($cedulaAlert);
                }

                if (result && result.status === "ok") {
                    // Cédula encontrada
                    $inputCedula.css("border", "3px solid #15803d");
                    $submitBtn.prop("disabled", false);
                    $cedulaAlert.text("").remove();
                } else {
                    // Cédula no registrada
                    $inputCedula.css("border", "2px solid #991b1b");
                    $submitBtn.prop("disabled", true);
                    $cedulaAlert.text("Cédula no registrada.").css("color", "#991b1b");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error al verificar la cédula:", error);
                $inputCedula.css("border", "2px solid #991b1b");
                if ($cedulaAlert.length === 0) {
                    $cedulaAlert = $("<div>", {
                        id: "cedulaAlert",
                        role: "status",
                        "aria-live": "polite",
                        "aria-atomic": "true",
                        css: { 
                            "font-size": "13px", 
                            "font-weight": "500", 
                            "margin-top": "5px", 
                            "margin-bottom": "8px",
                            "color": "#991b1b"
                        }
                    });
                    $inputCedula.after($cedulaAlert);
                }
                $cedulaAlert.text("⚠️ Error al conectar con el servidor.");
                $submitBtn.prop("disabled", true);
            }
        });
    });

    $("#loginForm").on("submit", function(e) {
        e.preventDefault();

        const $submitBtn = $(this).find('button[type="submit"]');
        const originalBtnText = $submitBtn.text() || 'Ingresar al sistema';
        
        // Alertas del formulario
        let $msgBox = $("#loginAlert");
        if ($msgBox.length === 0) {
            $msgBox = $("<div>", {
                id: "loginAlert",
                class: "login-message",
                role: "status",
                "aria-live": "polite",
                "aria-atomic": "true",
                css: {
                    "margin-bottom": "12px", 
                    "padding": "10px", 
                    "border-radius": "6px", 
                    "font-size": "14px", 
                    "font-weight": "500", 
                    "text-align": "center"
                }
            });
            $(this).prepend($msgBox);
        }
        $msgBox.hide();

        const formDataArray = $(this).serializeArray();
        const datos = {};
        $.each(formDataArray, function(i, field) {
            datos[field.name] = field.value;
        });
        datos.cedula = String(datos.cedula || "").replace(/\D/g, "");

        $submitBtn.prop("disabled", true).text("Ingresando...");

        const iniciarCuentaRegresiva = (segundos) => {
            let restante = Math.max(0, parseInt(segundos, 10) || 0);
            $submitBtn.prop("disabled", true).text(`Espera ${restante}s…`);
            const intervalo = setInterval(() => {
                restante--;
                if (restante <= 0) {
                    clearInterval(intervalo);
                    $submitBtn.prop("disabled", false).text(originalBtnText);
                } else {
                    $submitBtn.text(`Espera ${restante}s…`);
                }
            }, 1000);
        };

        $.ajax({
            url: "api/auth/login",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(datos),
            dataType: "json",
            success: function(result) {
                if (result && result.status === "ok") {
                    $inputPassword.removeClass("is-invalid").addClass("is-valid");

                    const destino = result.redirect || "perfil";
                    if (typeof mostrarNotificacion === 'function') {
                        mostrarNotificacion("¡Bienvenido! Redireccionando…", "success");
                    }
                    setTimeout(function() {
                        window.location.href = destino;
                    }, 1200);
                } else {
                    const errorMsg = result?.message || "Error al iniciar sesión";
                    $msgBox.text(errorMsg).show();
                    marcarClaveInvalida();
                    if (result?.data?.retry_after) {
                        iniciarCuentaRegresiva(result.data.retry_after);
                    } else {
                        $submitBtn.prop("disabled", false).text(originalBtnText);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error("Error en login:", error);
                let errorMsg = "Error al conectar con el servidor";
                let resJson = null;
                try {
                    resJson = JSON.parse(xhr.responseText);
                    if (resJson && resJson.message) {
                        errorMsg = resJson.message;
                    }
                } catch(e) {}

                $msgBox.text(errorMsg).show();
                marcarClaveInvalida();
                if (resJson?.data?.retry_after) {
                    iniciarCuentaRegresiva(resJson.data.retry_after);
                } else {
                    $submitBtn.prop("disabled", false).text(originalBtnText);
                }
            }
        });
    });
}

const signupForm = document.getElementById("registroUsuarioForm") 

if (signupForm) {
    signupForm.addEventListener("submit", async (e) => {
        e.preventDefault()
        const submitBtn = signupForm.querySelector('button[type="submit"]')
        const originalBtnText = submitBtn ? submitBtn.textContent : 'Registrar'

        let alertBox = signupForm.querySelector(".signup-alert")
        if (!alertBox) {
            alertBox = document.createElement("div")
            alertBox.className = "signup-alert"
            alertBox.setAttribute("role", "status")
            alertBox.setAttribute("aria-live", "polite")
            alertBox.setAttribute("aria-atomic", "true")
            alertBox.style.cssText = "margin-bottom: 12px; padding: 10px; border-radius: 6px; font-size: 14px; font-weight: 500; text-align: center;"
            signupForm.prepend(alertBox)
        }
        alertBox.style.display = "none"

        const formData = new FormData(signupForm)
        const datos = Object.fromEntries(formData.entries())

        const clave1 = document.getElementById("contrasena")
        const clave2 = document.getElementById("contrasena_confirmar")
        if (clave1 && clave2 && clave1.value !== clave2.value) {
            alertBox.textContent = "Las contraseñas no coinciden."
            alertBox.style.backgroundColor = "#fee2e2"
            alertBox.style.color = "#991b1b"
            alertBox.style.border = "1px solid #f87171"
            alertBox.style.display = "block"
            return
        }

        try {
            if (submitBtn) {
                submitBtn.disabled = true
                submitBtn.textContent = "Registrando..."
            }

            const response = await fetch("api/users", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(datos)
            })
            
            const result = await response.json().catch(() => null)

            if (!response.ok || !result || result.status !== "ok") {
                const error = result?.message || (response.status + ": " + response.statusText)
                alertBox.textContent = error
                alertBox.style.backgroundColor = "#fee2e2"
                alertBox.style.color = "#991b1b"
                alertBox.style.border = "1px solid #f87171"
                alertBox.style.display = "block"
                if (submitBtn) {
                    submitBtn.disabled = false
                    submitBtn.textContent = originalBtnText
                }
                return
            }

            alertBox.textContent = result.message || "Usuario registrado con éxito"
            alertBox.style.backgroundColor = "#dcfce7"
            alertBox.style.color = "#166534"
            alertBox.style.border = "1px solid #86efac"
            alertBox.style.display = "block"

            setTimeout(() => {
                window.location.href = result.redirect || "perfil"
            }, 1000)
        } catch (error) {
            console.error("Error en registro:", error)
            alertBox.textContent = "Error al conectar con el servidor"
            alertBox.style.backgroundColor = "#fee2e2"
            alertBox.style.color = "#991b1b"
            alertBox.style.border = "1px solid #f87171"
            alertBox.style.display = "block"
            if (submitBtn) {
                submitBtn.disabled = false
                submitBtn.textContent = originalBtnText
            }
        }
    })
}