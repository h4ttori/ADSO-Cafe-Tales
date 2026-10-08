<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Iniciar sesión"/>
</jsp:include>

<section class="tarjeta tarjeta-login">
    <h1>Iniciar sesión</h1>

    <c:if test="${param.salida == '1'}">
        <p class="aviso aviso-ok" role="status">Sesión cerrada.</p>
    </c:if>
    <c:if test="${param.registrado == '1'}">
        <p class="aviso aviso-ok" role="status">Cuenta creada. Ya puedes iniciar sesión.</p>
    </c:if>
    <c:if test="${not empty error}">
        <p class="aviso aviso-error" role="alert"><c:out value="${error}"/></p>
    </c:if>

    <form method="post" action="${pageContext.request.contextPath}/login" data-validar novalidate>
        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required autocomplete="username"
               maxlength="120" value="<c:out value='${email}'/>" autofocus>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required minlength="1"
               autocomplete="current-password">

        <button type="submit" class="boton">Entrar</button>
    </form>
    <p class="nota">¿No tienes cuenta? <a href="${pageContext.request.contextPath}/registro">Regístrate</a></p>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
